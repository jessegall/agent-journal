<?php

declare(strict_types=1);

namespace App\Providers;

use App\Docker\Contracts\DockerApi;
use App\Docker\LoggingDockerApi;
use Illuminate\Support\ServiceProvider;

/**
 * Core's Docker: the Docker Engine API the journal talks to, with every call logged.
 */
final class DockerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DockerApi::class, LoggingDockerApi::class);
    }
}
