<?php

namespace App\Models;

use App\Support\UsState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class City extends Model
{
    /** City pages with fewer live stores than this are kept out of search engines. */
    public const MIN_INDEXABLE = 3;

    protected $fillable = ['name', 'slug', 'state', 'description', 'lat', 'lng', 'population'];

    protected static function booted(): void
    {
        static::saving(function (City $city) {
            // Only a city without a slug gets one, so live URLs never change.
            if (empty($city->slug)) {
                $city->slug = static::makeSlug((string) $city->name, $city->state);
            }
        });
    }

    /** The first Albany is "albany"; a later one in Georgia is "albany-ga". */
    public static function makeSlug(string $name, ?string $state = null): string
    {
        $slug = $base = Str::slug($name);
        $taken = fn (string $s) => static::where('slug', $s)->exists();

        if ($taken($slug) && filled($state)) {
            $slug = $base = $base.'-'.Str::slug($state);
        }

        for ($i = 2; $taken($slug); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Another city with this name in this state. A blank state only matches a blank state. */
    public static function twin(string $name, ?string $state, ?int $exceptId = null): ?self
    {
        $state = UsState::normalize($state);

        return static::where('name', $name)
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->get()
            ->first(fn ($c) => UsState::normalize($c->state) === $state);
    }

    /** The closest cities that have live stores (in $category, when given), nearest first. */
    public function nearby(?Category $category = null, int $limit = 10, int $miles = 250): Collection
    {
        [$lat, $lng] = [(float) $this->lat, (float) $this->lng];

        if (! $lat || ! $lng) {
            return new Collection();
        }

        return static::whereHas('activeBusinesses', fn ($q) => $q->when($category, fn ($w) => $w->where('category_id', $category->id)))
            ->whereKeyNot($this->id)
            ->whereNotNull('lat')->whereNotNull('lng')
            ->select('cities.*')
            ->selectRaw(
                '3959 * ACOS(LEAST(1, GREATEST(-1, COS(RADIANS(?)) * COS(RADIANS(lat)) * COS(RADIANS(lng) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(lat))))) AS distance',
                [$lat, $lng, $lat]
            )
            ->orderBy('distance')
            ->take($limit)
            ->get()
            ->filter(fn ($c) => $c->distance <= $miles)
            ->values();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    public function activeBusinesses()
    {
        return $this->hasMany(Business::class)->where('is_active', true);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->state ? "{$this->name}, {$this->state}" : $this->name;
    }
}
