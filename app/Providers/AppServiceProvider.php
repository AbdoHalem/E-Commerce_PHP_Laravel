<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\CloudinaryImageStorageService;
use App\Services\ImageStorageService;
use App\Services\LocalImageStorageService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ImageStorageService::class, fn (): ImageStorageService => match (config('store.image_driver')) {
            'local' => $this->app->make(LocalImageStorageService::class),
            'cloudinary' => $this->app->make(CloudinaryImageStorageService::class),
            default => throw new InvalidArgumentException('Unknown image storage driver.'),
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        foreach (['global' => 120, 'auth' => 10, 'cart' => 30] as $name => $requests) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($requests)->by($request->ip()));
        }

        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(5)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    }
}
