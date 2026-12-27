<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\City;
use App\Support\UsState;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fills in missing city states (and coordinates) from the ZIP codes of the stores listed there,
 * and splits cities that mix stores from several states.
 *
 *   cities:states                          report only
 *   cities:states --apply                  fill in the unambiguous ones
 *   cities:states --split=albany,allen     show how these would be split
 *   cities:states --split=albany --apply   split them
 */
class CityStates extends Command
{
    protected $signature = 'cities:states
        {--split= : Comma-separated city slugs to split by state}
        {--apply : Save the changes (without it nothing is written)}';

    protected $description = 'Fill in city states from store ZIP codes and split mixed cities';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $code = $this->option('split') !== null
            ? $this->split(array_filter(array_map('trim', explode(',', $this->option('split')))), $apply)
            : $this->fill($apply);

        if (! $apply) {
            $this->newLine();
            $this->warn('Nothing was saved. Add --apply to save these changes.');
        }

        return $code;
    }

    protected function fill(bool $apply): int
    {
        $filled = $placed = $noZip = 0;
        $mixed = $clash = [];

        City::query()->chunkById(200, function (Collection $cities) use ($apply, &$filled, &$placed, &$noZip, &$mixed, &$clash) {
            $stores = Business::whereIn('city_id', $cities->pluck('id'))
                ->get(['id', 'city_id', 'address', 'is_active', 'lat', 'lng'])->groupBy('city_id');

            foreach ($cities as $city) {
                $groups = $this->byState($stores->get($city->id, collect()));

                // "Nearby cities" needs coordinates; mixed cities get theirs when split.
                if ((! $city->lat || ! $city->lng) && $groups->count() <= 1
                    && $center = $this->center($stores->get($city->id, collect()))) {
                    $placed++;
                    if ($apply) {
                        $city->update($center);
                    }
                }

                $states = $groups->keys();
                $own = UsState::code($city->state);

                if ($states->count() > 1 || ($own && $states->isNotEmpty() && ! $states->contains($own))) {
                    $mixed[] = [$city->slug, $city->state ?: '—', $this->summary($groups)];
                } elseif (filled($city->state)) {
                    continue;
                } elseif ($states->isEmpty()) {
                    $noZip++;
                } elseif (City::twin($city->name, $states->first(), $city->id)) {
                    $clash[] = $city->slug.' → '.$states->first();
                } else {
                    $filled++;
                    if ($apply) {
                        $city->update(['state' => $states->first()]);
                    }
                }
            }
        });

        $this->info(($apply ? 'States filled in: ' : 'States that can be filled in: ').$filled);
        $this->info(($apply ? 'Coordinates filled in: ' : 'Coordinates that can be filled in: ').$placed);
        $this->line("Left blank, no usable ZIP code: {$noZip}");

        if ($clash) {
            $this->warn('Skipped, that city and state already exist: '.implode(', ', $clash));
        }

        if ($mixed) {
            $this->newLine();
            $this->warn('Cities whose stores are in more than one state, or not in the city\'s own state ('.count($mixed).'):');
            $this->table(['City', 'State now', 'Stores by state'], $mixed);
            $this->line('A single odd store is often a wrong ZIP code. Fix that profile instead of splitting.');
        }

        return self::SUCCESS;
    }

    protected function split(array $slugs, bool $apply): int
    {
        $status = self::SUCCESS;

        foreach ($slugs as $slug) {
            $city = City::where('slug', $slug)->first();

            if (! $city) {
                $this->error("{$slug}: no such city");
                $status = self::FAILURE;
                continue;
            }

            $groups = $this->byState($city->businesses()->get(['id', 'city_id', 'address', 'is_active', 'lat', 'lng']));
            // The existing page, and its URL, stays with the state that has the most live stores.
            $keep = UsState::normalize($city->state) ?: $groups->keys()->first();

            if (! $keep || $groups->keys()->diff([$keep])->isEmpty()) {
                $this->line("{$slug}: nothing to split");
                continue;
            }

            if (City::twin($city->name, $keep, $city->id)) {
                $this->error("{$slug}: another {$city->name}, {$keep} already exists");
                $status = self::FAILURE;
                continue;
            }

            $this->info("{$city->name}: /jewelry/{$city->slug} stays as {$city->name}, {$keep}");

            DB::transaction(function () use ($city, $groups, $keep, $apply) {
                if ($apply) {
                    $city->update(['state' => $keep] + $this->center($groups->get($keep, collect())));
                }

                foreach ($groups->except([$keep]) as $state => $stores) {
                    $target = City::twin($city->name, $state);
                    $slug = $target?->slug ?? City::makeSlug($city->name, $state);
                    $live = $stores->where('is_active', true)->count();
                    $this->line("  {$stores->count()} stores ({$live} live) → {$city->name}, {$state}  /jewelry/{$slug}".($target ? '' : '  (new)'));

                    if (! $apply) {
                        continue;
                    }

                    if (! $target) {
                        $target = City::create(['name' => $city->name, 'state' => $state] + $this->center($stores));
                        $target->categories()->sync($city->categories()->pluck('categories.id'));
                    }

                    Business::whereIn('id', $stores->pluck('id'))->update(['city_id' => $target->id]);
                }
            });
        }

        return $status;
    }

    /** Stores with a known state, grouped by it: most live stores first, then most stores. */
    protected function byState(Collection $stores): Collection
    {
        return $stores->toBase()
            ->groupBy(fn ($b) => UsState::fromAddress($b->address) ?? '')
            ->except([''])
            ->sortByDesc(fn ($g) => $g->where('is_active', true)->count() * 100000 + $g->count());
    }

    protected function summary(Collection $groups): string
    {
        return $groups->map(fn ($g, $state) => "{$state} {$g->count()} (".$g->where('is_active', true)->count().' live)')->implode(', ');
    }

    /** Average position of the stores, so the map and nearby cities are right. */
    protected function center(Collection $stores): array
    {
        $placed = $stores->filter(fn ($b) => $b->lat && $b->lng);

        return $placed->isEmpty() ? [] : [
            'lat' => round($placed->avg('lat'), 7),
            'lng' => round($placed->avg('lng'), 7),
        ];
    }
}
