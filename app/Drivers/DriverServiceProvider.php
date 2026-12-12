<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Claude\HookProtocol as ClaudeHooks;
use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver as ClaudeTerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\ExecDriver;
use App\Drivers\Codex\HookProtocol as CodexHooks;
use App\Drivers\Codex\TerminalDriver as CodexTerminalDriver;
use App\Engine\Docker\Contracts\DockerService as DockerServiceContract;
use App\Engine\Docker\LoggingDockerService;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Providers\CodexAccountProvider;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\ProviderHooksRegistry;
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
        PrintDriver::KEY => PrintDriver::class,
        ClaudeTerminalDriver::KEY => ClaudeTerminalDriver::class,
        CodexTerminalDriver::KEY => CodexTerminalDriver::class,
    ];

    /**
     * Each account provider, by the key it is stored under.
     */
    private const array PROVIDERS = [
        ClaudeAccountProvider::KEY => ClaudeAccountProvider::class,
        CodexAccountProvider::KEY => CodexAccountProvider::class,
    ];

    /**
     * Each provider's hooks, by the word its relay names it with.
     */
    private const array HOOKS = [
        ClaudeHooks::PROVIDER => ClaudeHooks::class,
        CodexHooks::PROVIDER => CodexHooks::class,
    ];

    public function register(): void
    {
        $this->app->singleton(DriverRegistry::class, $this->registry(...));
        $this->app->singleton(ProviderHooksRegistry::class, $this->hooksRegistry(...));
        $this->app->singleton(AccountProviderRegistry::class, static fn (): AccountProviderRegistry => new AccountProviderRegistry(self::PROVIDERS));
        $this->app->bind(ProgramLauncher::class, DockerProgramLauncher::class);
        $this->app->bind(LoginLauncher::class, DockerLoginLauncher::class);
        $this->app->bind(DockerServiceContract::class, LoggingDockerService::class);
    }

    /**
     * Makes the registry of the drivers.
     */
    private function registry(Application $app): DriverRegistry
    {
        return new DriverRegistry($app, self::DRIVERS);
    }

    /**
     * Makes the registry of the providers' hooks.
     */
    private function hooksRegistry(Application $app): ProviderHooksRegistry
    {
        return new ProviderHooksRegistry($app, self::HOOKS);
    }
}
