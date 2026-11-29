<?php

namespace App\Providers;

use App\Models\Setting;
use App\Support\SocialLinks;
use Illuminate\Contracts\View\View as ViewContract;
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
        View::composer('studio.footer', function (ViewContract $view): void {
            $settings = Setting::studioInformation();
            $view->with([
                'studioInformation' => $settings,
                'socialLinks' => SocialLinks::fromSettings($settings, app()->getLocale()),
            ]);
        });
    }
}
