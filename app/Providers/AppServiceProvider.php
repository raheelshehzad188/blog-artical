<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\SiteSetting;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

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
        View::composer('frontend.*', function ($view): void {
            $settings = SiteSetting::query()->first() ?? new SiteSetting([
                'site_name' => 'مدونة عربية',
                'logo_url' => null,
                'primary_color' => '#0f766e',
                'accent_color' => '#f59e0b',
                'text_color' => '#111827',
                'background_color' => '#f8fafc',
            ]);

            $navCategories = Category::query()
                ->whereNull('parent_id')
                ->with('subcategories')
                ->orderBy('name')
                ->get();

            $view->with([
                'siteSettings' => $settings,
                'navCategories' => $navCategories,
            ]);
        });
    }
}
