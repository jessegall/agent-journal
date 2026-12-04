<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Bootstrap\Psr4ClassNames;
use App\Support\Files\Contracts\Files as FilesContract;
use App\Support\Files\Files;
use App\Support\ProjectCode;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Core's file funnel: one Files for the life of the application, shared by the boot and every request, so they
 * share one content cache and one read flag.
 */
final class FilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Psr4ClassNames::class, Psr4ClassNames::fromComposer(...));
        $this->app->singleton(
            ProjectCode::class,
            fn (Application $app) => ProjectCode::over($app->basePath(), $app->make(Psr4ClassNames::class)),
        );
        $this->app->singleton(FilesContract::class, Files::class);
    }
}
