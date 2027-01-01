<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers;
use App\Drivers\Console\AgentImageBuildStarter;
use App\Drivers\Console\AgentImageMaker;
use App\Drivers\Data\ShippedModelListData;
use App\Drivers\Jobs\RunDriverUpdate;
use App\Drivers\Listeners\BuildImagesAtStart;
use App\Drivers\Listeners\ClearFilesOfGoneRecord;
use App\Drivers\Listeners\StopOfflineAgentContainer;
use App\Drivers\Listeners\StopRequestedTurn;
use App\Drivers\Listeners\SweepAtStart;
use App\Engine\Docker\ClientSocketDockers;
use App\Engine\Docker\Contracts;
use App\Engine\Docker\LoggingDockerService;
use App\Engine\Docker\ShortLivedContainerRunner;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\Drivers\Accounts;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\CleanUp;
use App\Engine\Drivers\Contracts\DisposableAgent;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Contracts\FolderSnapshotReader;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Events\ProcessesPruned;
use App\Events\ActorRetired;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Lists each driver once, by its account provider, which brings its drivers, its hooks and its files.
 */
final class DriverServiceProvider extends ServiceProvider
{
    private const array PROVIDERS = [Claude\ClaudeAccountProvider::class, Codex\CodexAccountProvider::class];

    /**
     * What answers one prompt with a provider's driver, without an agent.
     */
    private const array DISPOSABLE_DRIVERS = [Claude\DisposableDriver::class, Codex\DisposableDriver::class];

    /**
     * The minutes after which a job that did not end counts as cut off, such as by a restart, and runs again.
     */
    private const int LOCK_MINUTES = 10;

    /**
     * The same for a job that runs once an hour.
     */
    private const int HOURLY_LOCK_MINUTES = 60;

    /**
     * The class that fills each contract of the drivers.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        Drivers\Contracts\ImageKeyCalculator::class => ImageKeyCalculator::class,
        Drivers\Contracts\TerminalProcessQueue::class => TerminalProcessQueue::class,
        Drivers\Contracts\TerminalProcessReports::class => TerminalProcessReports::class,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function register(): void
    {
        $this->app->singleton(DriverRegistry::class, $this->registry(...));

        $this->app->singleton(
            AccountProviderRegistry::class,
            static fn (Application $app): AccountProviderRegistry => new AccountProviderRegistry(self::PROVIDERS, $app),
        );

        $this->app->alias(AccountProviderRegistry::class, Accounts\Contracts\AccountProviderRegistry::class);

        $this->app->singleton(ShippedModelListData::class, $this->shippedModels(...));

        $this->bindDockerImplementations();
    }

    /**
     * The models of the Codex the journal ships.
     */
    private function shippedModels(): ShippedModelListData
    {
        return ShippedModelListData::from($this->app->make(Filesystem::class)->json(ShippedModelListData::FILE));
    }

    /**
     * Binds every contract the drivers fill through Docker to its Docker class.
     */
    private function bindDockerImplementations(): void
    {
        $this->app->bind(DriverLauncher::class, DockerDriverLauncher::class);
        $this->app->bind(Drivers\Contracts\LockedFileSource::class, LockedFileSource::class);
        $this->app->bind(ProviderImageDescriber::class, AgentImageBuilder::class);
        $this->app->bind(ProcessLauncher::class, DockerProcessLauncher::class);
        $this->app->bind(CheckoutFileReader::class, DockerCheckoutFileReader::class);
        $this->app->bind(FolderSnapshotReader::class, DockerFolderSnapshotReader::class);
        $this->app->bind(FilePublisher::class, DockerFilePublisher::class);
        $this->app->bind(LoginLauncher::class, DockerLoginLauncher::class);
        $this->app->bind(CleanUp\Contracts\AgentFileStore::class, AgentFileStore::class);
        $this->app->bind(DisposableAgent::class, Drivers\DisposableAgent::class);

        $this->app->scoped(Contracts\DockerService::class, LoggingDockerService::class);
        $this->app->bind(Contracts\ShortLivedContainerRunner::class, ShortLivedContainerRunner::class);
        $this->app->bind(Contracts\SocketDockers::class, ClientSocketDockers::class);
    }

    /**
     * Has a driver stopped once its agent is offline or its turn must end, the files of an agent or a process that is
     * gone removed, and what is left of commands removed by the clock.
     */
    public function boot(Dispatcher $events): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([AgentImageBuildStarter::class, AgentImageMaker::class]);
        }

        $events->listen(
            ActorPresenceWentOffline::class,
            RequestContainerListener::for(StopOfflineAgentContainer::class),
        );

        $events->listen(DriverRunStopRequested::class, RequestContainerListener::for(StopRequestedTurn::class));

        $events->listen(
            [ActorRetired::class, ProcessesPruned::class],
            RequestContainerListener::for(ClearFilesOfGoneRecord::class),
        );

        $events->listen(CommandStarting::class, SweepAtStart::class);
        $events->listen(CommandStarting::class, BuildImagesAtStart::class);

        $this->callAfterResolving(Schedule::class, self::scheduleCleaning(...));
    }

    /**
     * Schedules the end of what commands left in containers and of containers nobody uses, the removal of temporary files
     * of agents and of the signals of ended runs, and the look for newer drivers.
     */
    private static function scheduleCleaning(Schedule $schedule): void
    {
        $schedule->call(DriverWorkSignals::class.'@removeOrphans')
            ->everyTenMinutes()
            ->name('remove-old-driver-signals');

        $schedule->call(AgentContainerSweeper::class)
            ->everyFiveMinutes()
            ->name('sweep-agent-containers')
            ->withoutOverlapping(self::LOCK_MINUTES);

        $schedule->call(UnusedAgentContainerCleaner::class)
            ->everyMinute()
            ->name('stop-unused-agent-containers')
            ->withoutOverlapping(self::LOCK_MINUTES);

        $schedule->call(TemporaryVolumeCleaner::class)
            ->hourly()
            ->name('remove-temporary-files')
            ->withoutOverlapping(self::HOURLY_LOCK_MINUTES);

        $schedule->call(static fn (QueueingDispatcher $jobs) => $jobs->dispatch(new RunDriverUpdate()))
            ->everySixHours()
            ->name('update-drivers');
    }

    /**
     * Makes the registry of the drivers.
     */
    private function registry(Application $app): DriverRegistry
    {
        return new DriverRegistry($app->make(AccountProviderRegistry::class)->drivers(), self::DISPOSABLE_DRIVERS);
    }
}
