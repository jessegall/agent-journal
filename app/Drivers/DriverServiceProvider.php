<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\DriverRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Lists every driver by its key, by hand: one class per way a provider's program runs.
 */
final class DriverServiceProvider extends ServiceProvider
{
    private const array DRIVERS = [
        StreamJsonDriver::KEY => StreamJsonDriver::class,
        AppServerDriver::KEY => AppServerDriver::class,
    ];

    public function register(): void
    {
        $this->app->singleton(DriverRegistry::class, $this->registry(...));
    }

    private function registry(Application $app): DriverRegistry
    {
        return new DriverRegistry($app, self::DRIVERS);
    }
}
