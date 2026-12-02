<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Docker\Contracts\DockerService as Docker;
use App\Support\Docker\LoggingDockerService;
use Illuminate\Support\ServiceProvider;

/**
 * Core's Docker: the containers agents run in, started and stopped by the journal itself.
 */
final class DockerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Docker::class, LoggingDockerService::class);
    }
}
