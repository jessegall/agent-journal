<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Support\Bootstrap\Psr4ClassNameReader;
use App\Deprecated\Support\Files\Contracts\FileService as FilesContract;
use App\Deprecated\Support\Files\FileService;
use App\Deprecated\Support\ProjectCode;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Core's file funnel: one FileService for the life of the application, shared by the boot and every request, so they
 * share one content cache and one read flag.
 *
 * @deprecated
 */
final class FilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Psr4ClassNameReader::class, Psr4ClassNameReader::fromComposer(...));

        $this->app->singleton(
            ProjectCode::class,
            fn (Application $app) => $this->projectCode($app),
        );

        $this->app->singleton(FilesContract::class, FileService::class);
    }

    private function projectCode(Application $app): ProjectCode
    {
        $names = $app->make(Psr4ClassNameReader::class);

        if (! $app->bound(ReflectorFactory::class)) {
            return ProjectCode::over($app->basePath(), $names);
        }

        $reflectors = $app->make(ReflectorFactory::class);

        return ProjectCode::over($app->basePath(), $names, $reflectors);
    }
}
