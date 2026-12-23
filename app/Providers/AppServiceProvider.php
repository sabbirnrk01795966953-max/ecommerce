<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('oms-catalog', function (Request $request) {
            try {
                $perMinute = (int) Setting::getValue('oms_catalog_rate_limit', config('oms_catalog.rate_limit', 120));
            } catch (\Throwable) {
                $perMinute = (int) config('oms_catalog.rate_limit', 120);
            }
            return Limit::perMinute(max(10, min($perMinute, 1200)))->by($request->ip());
        });

        View::composer('*', function ($view) {
            $settings = [];
            $navCategories = collect();
            try {
                if (Schema::hasTable('settings')) {
                    $settings = Setting::query()->pluck('value', 'key')->all();
                }
                if (Schema::hasTable('categories') && Schema::hasTable('subcategories')) {
                    $navCategories = Category::query()
                        ->where('is_active', true)
                        ->with(['subcategories' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
                        ->orderBy('sort_order')
                        ->get();
                }
            } catch (\Throwable) {
                $settings = [];
                $navCategories = collect();
            }
            $view->with('siteSettings', $settings)->with('navCategories', $navCategories);
        });
    }
}
