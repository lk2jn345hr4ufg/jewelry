<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Behind Cloudflare a request can reach PHP as plain http. Canonical,
        // sitemap and structured-data URLs must be https on the live site.
        if (request()->getHost() === 'gleamion.com') {
            URL::forceScheme('https');
        }
    }
}
