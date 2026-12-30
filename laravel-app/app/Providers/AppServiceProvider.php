<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('storefront.*', function ($view): void {
            $view->with('siteSettings', DB::table('website_settings')->pluck('setting_value', 'setting_key')->all());
        });
        View::composer('storefront.home', function ($view): void {
            $view->with('homepageBanners', DB::table('banners')
                ->where('is_active', 1)
                ->where('placement', 'homepage')
                ->orderBy('sort_order')
                ->limit(3)
                ->get());
        });
    }
}
