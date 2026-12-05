<?php

namespace App\Providers;

use App\Models\Collection;
use App\Models\Design;
use App\Models\Setting;
use App\Support\SocialLinks;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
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
        if (! $this->app->isLocal()) {
            Vite::useHotFile(storage_path('framework/vite.hot'));
        }

        View::composer('studio.navigation', function (ViewContract $view): void {
            $data = $view->getData();
            $collections = $data['collections'] ?? Collection::published()->orderBy('id')->limit(4)
                ->get(['id', 'slug_fa', 'slug_en', 'name_fa', 'name_en']);
            $raven = array_key_exists('featured', $data) ? $data['featured'] : Design::visible()
                ->where('slug_en', 'zagh-raven')->first(['slug_fa', 'slug_en']);

            $view->with([
                'navigationCollections' => $collections->take(4),
                'navigationRaven' => $raven,
            ]);
        });

        View::composer('studio.footer', function (ViewContract $view): void {
            $settings = Setting::studioInformation();
            $view->with([
                'studioInformation' => $settings,
                'socialLinks' => SocialLinks::fromSettings($settings, app()->getLocale()),
            ]);
        });
    }
}
