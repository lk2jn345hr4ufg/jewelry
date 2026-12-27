<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public const PER_PAGE = 9;

    /** From this share of a city's stores, a category page is a near-copy of the city page. */
    public const DUPLICATE_SHARE = 0.8;

    public function show(City $city)
    {
        return $this->renderListing($city, null);
    }

    public function category(City $city, Category $category)
    {
        return $this->renderListing($city, $category);
    }

    protected function renderListing(City $city, ?Category $category)
    {
        $query = Business::active()
            ->with(['category', 'city'])
            ->where('city_id', $city->id)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->orderBy('name')
            ->orderBy('id');

        $total = (clone $query)->count();
        $page = max(1, (int) request()->query('page', 1));
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        abort_if($page > $pages, 404);

        $offset = ($page - 1) * self::PER_PAGE;
        $businesses = $query->skip($offset)->take(self::PER_PAGE)->get();

        // All active businesses for the map (capped for payload size)
        $mapBusinesses = Business::active()
            ->where('city_id', $city->id)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->whereNotNull('lat')->whereNotNull('lng')
            ->take(200)
            ->get()
            ->map(fn ($b) => [
                'name' => $b->name,
                'lat' => $b->lat,
                'lng' => $b->lng,
                'address' => $b->address,
                'url' => route('business.show', $b),
            ]);

        // Cities that are really close; the biggest ones only when none are.
        $nearbyCities = $city->nearby($category);
        $areNearby = $nearbyCities->isNotEmpty();
        if (! $areNearby) {
            $inCategory = fn ($q) => $q->when($category, fn ($w) => $w->where('category_id', $category->id));
            $nearbyCities = City::whereHas('activeBusinesses', $inCategory)
                ->whereKeyNot($city->id)
                ->withCount(['activeBusinesses' => $inCategory])
                ->orderByDesc('active_businesses_count')
                ->orderBy('name')
                ->take(10)
                ->get();
        }

        // Categories connected to this city (admin-managed), fallback to categories with businesses here
        $cityCategories = $city->categories()->orderBy('name')->get();
        if ($cityCategories->isEmpty()) {
            $cityCategories = Category::whereHas('businesses', fn ($q) => $q->where('city_id', $city->id)->where('is_active', true))
                ->orderBy('name')->get();
        }

        return view('city', [
            'city' => $city,
            'category' => $category,
            'businesses' => $businesses,
            'total' => $total,
            'mapBusinesses' => $mapBusinesses,
            'nearbyCities' => $nearbyCities,
            'areNearby' => $areNearby,
            'page' => $page,
            'pages' => $pages,
            'nextOffset' => $offset + $businesses->count(),
            'cityCategories' => $cityCategories,
            'canonicalUrl' => $this->canonicalFor($city, $category, $total, $page),
            'hasMore' => $page < $pages,
        ]);
    }

    /**
     * The city page, when this category holds nearly all of the city's stores;
     * null keeps the page's own canonical. It switches back by itself once the
     * city gets enough stores in other categories.
     */
    protected function canonicalFor(City $city, ?Category $category, int $total, int $page): ?string
    {
        // Thin category pages carry noindex, which must not be mixed with a canonical to another URL.
        if (! $category || $total < City::MIN_INDEXABLE) {
            return null;
        }

        if ($total < $city->activeBusinesses()->count() * self::DUPLICATE_SHARE) {
            return null;
        }

        return route('city.show', $city).($page > 1 ? '?page='.$page : '');
    }

    public function loadBusinesses(Request $request, City $city)
    {
        $offset = max(0, (int) $request->query('offset', 0));
        $categorySlug = $request->query('category');
        $category = $categorySlug ? Category::where('slug', $categorySlug)->first() : null;

        $query = Business::active()
            ->with(['category', 'city'])
            ->where('city_id', $city->id)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->orderBy('name')
            ->orderBy('id');

        $total = (clone $query)->count();
        $businesses = $query->skip($offset)->take(self::PER_PAGE)->get();

        $html = '';
        foreach ($businesses as $business) {
            $html .= view('partials.business-card', compact('business'))->render();
        }

        return response()->json([
            'html' => $html,
            'hasMore' => $total > $offset + self::PER_PAGE,
        ]);
    }
}
