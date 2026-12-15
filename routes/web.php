<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SiteAccessController;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tools', [\App\Http\Controllers\ToolController::class, 'index'])->name('tools.index');
Route::get('/tools/{slug}', [\App\Http\Controllers\ToolController::class, 'show'])->name('tools.show');

Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{slug}', [\App\Http\Controllers\BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');

Route::get('/sitemap-blog.xml', [\App\Http\Controllers\SitemapController::class, 'blog'])->name('sitemap.blog');
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-pages.xml', [\App\Http\Controllers\SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-tools.xml', [\App\Http\Controllers\SitemapController::class, 'tools'])->name('sitemap.tools');
Route::get('/sitemap-categories.xml', [\App\Http\Controllers\SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-cities.xml', [\App\Http\Controllers\SitemapController::class, 'cities'])->name('sitemap.cities');
Route::get('/sitemap-businesses.xml', [\App\Http\Controllers\SitemapController::class, 'businesses'])->name('sitemap.businesses');

Route::post('/site-unlock', [SiteAccessController::class, 'unlock'])->name('site.unlock');
Route::get('/cities/load', [HomeController::class, 'loadCities'])->name('cities.load');
Route::get('/search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');
Route::get('/search', [SearchController::class, 'index'])->name('search');

Route::get('/deals', [CouponController::class, 'index'])->name('coupons.index');
Route::get('/deals/category/{category}', [CouponController::class, 'category'])->name('coupons.category');
Route::get('/deals/{business}', [CouponController::class, 'show'])->name('coupons.show');

Route::get('/business/{business}', [BusinessController::class, 'show'])->name('business.show');
Route::post('/business/{business}/reviews', [BusinessController::class, 'storeReview'])->name('business.review');

Route::get('/category/{category}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/category/{category}/businesses', [CategoryController::class, 'loadBusinesses'])->name('category.businesses');

Route::get('/jewelry/{city}', [CityController::class, 'show'])->name('city.show');
Route::get('/jewelry/{city}/businesses', [CityController::class, 'loadBusinesses'])->name('city.businesses');
Route::get('/jewelry/{city}/{category}', [CityController::class, 'category'])->name('city.category');

// ---------- Admin ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', Admin\CategoryController::class)->except(['show']);
        Route::resource('cities', Admin\CityController::class)->except(['show']);
        Route::resource('businesses', Admin\BusinessController::class)->except(['show']);
        Route::patch('businesses/{business}/toggle', [Admin\BusinessController::class, 'toggle'])->name('businesses.toggle');
        Route::post('businesses-bulk', [Admin\BusinessController::class, 'bulk'])->name('businesses.bulk');
        Route::resource('coupons', Admin\CouponController::class)->except(['show']);

        Route::get('site-check', [Admin\SiteCheckController::class, 'index'])->name('sitecheck.index');
        Route::post('site-check/run', [Admin\SiteCheckController::class, 'run'])->name('sitecheck.run');
        Route::post('site-check/reset', [Admin\SiteCheckController::class, 'reset'])->name('sitecheck.reset');
        Route::post('site-check/hide-dead', [Admin\SiteCheckController::class, 'hideDead'])->name('sitecheck.hidedead');
        Route::patch('site-check/{business}/hide', [Admin\SiteCheckController::class, 'hide'])->name('sitecheck.hide');

        Route::resource('redirects', Admin\RedirectController::class)->except(['show'])
            ->parameters(['redirects' => 'redirect']);
        Route::post('redirects-bulk', [Admin\RedirectController::class, 'bulk'])->name('redirects.bulk');

        Route::get('ai-rewrite', [Admin\AiContentController::class, 'index'])->name('ai.rewrite');
        Route::post('ai-rewrite/run', [Admin\AiContentController::class, 'run'])->name('ai.rewrite.run');

        Route::resource('posts', Admin\PostController::class)->except(['show']);
        Route::patch('posts/{post}/toggle', [Admin\PostController::class, 'toggle'])->name('posts.toggle');

        Route::get('import', [Admin\ImportController::class, 'form'])->name('import.form');
        Route::post('import/preview', [Admin\ImportController::class, 'preview'])->name('import.preview');
        Route::post('import/run', [Admin\ImportController::class, 'run'])->name('import.run');

        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/status', [Admin\ReviewController::class, 'updateStatus'])->name('reviews.status');
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
    });
});
