<?php

namespace App\Providers;

use App\Services\FootballData\FootballDataClient;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FootballDataClient::class, fn () => new FootballDataClient(
            baseUrl: config('services.football_data.base_url'),
            token: (string) config('services.football_data.token'),
            maxRequestsPerMinute: config('services.football_data.rate_limit'),
            timeout: config('services.football_data.timeout'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::personalAccessTokensExpireIn(now()->addHours(8));
    }
}
