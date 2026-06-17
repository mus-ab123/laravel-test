<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\ExternalApiService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExternalApiService::class, function (): ExternalApiService {
            return new ExternalApiService(
                (string) config('services.external_api.url'),
                (string) config('services.external_api.key')
            );
        });
    }

    public function boot(): void
    {
    }
}

