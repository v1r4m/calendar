<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // 항상 https 프록시(eta-caddy) 뒤에서 서빙되므로 프로덕션에선 생성 URL 을 https 로 강제
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
