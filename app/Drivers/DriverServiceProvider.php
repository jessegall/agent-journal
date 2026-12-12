<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Listeners\StopOfflineAgentContainer;
use App\Drivers\Listeners\StopRequestedTurn;
use App\Engine\Docker\Contracts;
use App\Engine\Docker\LoggingDockerService;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\ProviderHooksRegistry;
use App\Engine\Presence\Events\ActorPresenceUpdated;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Lists every driver by its class, by hand: one class per way a provider's program runs.
 */
final class DriverServiceProvider extends ServiceProvider
{
    private const array DRIVERS = [
        Claude\StreamJsonDriver::class,
        Claude\PrintDriver::class,
        Claude\TerminalDriver::class,
        Codex\AppServerDriver::class,
        Codex\ExecDriver::class,
        Codex\TerminalDriver::class,
    ];

    /**
     * Each account provider, by the key it is stored under.
     */
    private const array PROVIDERS = [
        Claude\ClaudeAccountProvider::KEY => Claude\ClaudeAccountProvider::class,
        Codex\CodexAccountProvider::KEY => Codex\CodexAccountProvider::class,
    ];

    /**
     * Each provider's hooks, by the word its relay names it with.
     */
    private const array HOOKS = [
        Claude\HookProtocol::PROVIDER => Claude\HookProtocol::class,
        Codex\HookProtocol::PROVIDER => Codex\HookProtocol::class,
    ];

    public function register(): void
    {
        $this->app->singleton(DriverRegistry::class, $this->registry(...));
        $this->app->singleton(ProviderHooksRegistry::class, $this->hooksRegistry(...));

        $this->app->singleton(
            AccountProviderRegistry::class,
            static fn (): AccountProviderRegistry => new AccountProviderRegistry(self::PROVIDERS),
        );

        $this->app->bind(ProgramLauncher::class, DockerProgramLauncher::class);
        $this->app->bind(ProcessLauncher::class, DockerProcessLauncher::class);
        $this->app->bind(LoginLauncher::class, DockerLoginLauncher::class);
        $this->app->bind(Contracts\DockerService::class, LoggingDockerService::class);
    }

    /**
     * Has a program stopped once its agent is offline or its turn must end.
     */
    public function boot(Dispatcher $events): void
    {
        $events->listen(ActorPresenceUpdated::class, RequestContainerListener::for(StopOfflineAgentContainer::class));
        $events->listen(DriverRunStopRequested::class, RequestContainerListener::for(StopRequestedTurn::class));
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
