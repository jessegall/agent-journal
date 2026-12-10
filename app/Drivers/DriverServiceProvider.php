<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Claude\HooksDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver as ClaudeTerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\ExecDriver;
use App\Drivers\Codex\TerminalDriver as CodexTerminalDriver;
use App\Engine\Docker\Contracts\DockerService as DockerServiceContract;
use App\Engine\Docker\LoggingDockerService;
use App\Engine\Drivers\Contracts\ProgramLauncher;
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
        ExecDriver::KEY => ExecDriver::class,
        HooksDriver::KEY => HooksDriver::class,
        ClaudeTerminalDriver::KEY => ClaudeTerminalDriver::class,
        CodexTerminalDriver::KEY => CodexTerminalDriver::class,
    ];

    public function register(): void
    {
        $this->app->singleton(DriverRegistry::class, $this->registry(...));
        $this->app->bind(ProgramLauncher::class, DockerProgramLauncher::class);
        $this->app->bind(DockerServiceContract::class, LoggingDockerService::class);
    }

    /**
     * Makes the registry of the drivers.
     */
    private function registry(Application $app): DriverRegistry
    {
        return new DriverRegistry($app, self::DRIVERS);
    }
}
