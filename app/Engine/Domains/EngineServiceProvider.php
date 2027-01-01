<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\RunningJobs;
use App\Engine\Actors\UserPermissions;
use App\Engine\Actors\UserReader;
use App\Engine\Background\Console\BackgroundRunner;
use App\Engine\Bus;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Bus\KeptMessageRule;
use App\Engine\Bus\LeftMessageSender;
use App\Engine\Bus\MessageCollector;
use App\Engine\Bus\Middleware\BindAuthenticatedActorMiddleware;
use App\Engine\Bus\Middleware\RefuseByStackMiddleware;
use App\Engine\Bus\Middleware\ResolveBindingsMiddleware;
use App\Engine\Bus\Middleware\ValidateDataMiddleware;
use App\Engine\Bus\RefusableCommandRegistry;
use App\Engine\Data\Validation\DataValidator;
use App\Engine\Dispatching\Console\EngineRunner;
use App\Engine\Docker\EndedContainerCleaner;
use App\Engine\Docker\UnusedImageCleaner;
use App\Engine\Domains;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Exceptions\RecordTypeTaken;
use App\Engine\DomainSwitches\Console\ReloadedDomainsAnnouncer;
use App\Engine\Drivers\Accounts\Listeners\GiveAccountsOfDeletedUser;
use App\Engine\Drivers\Accounts\UsageReceiptLog;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\DisposableAgents\DisposableAttemptLog;
use App\Engine\Drivers\DisposableAgents\DisposableUsageRecorder;
use App\Engine\Drivers\Events\AgentContainerStarted;
use App\Engine\Drivers\Events\AgentContainerStopped;
use App\Engine\Extensions\Console\ExtensionCopyComparer;
use App\Engine\Extensions\Console\ExtensionCopySnapshotter;
use App\Engine\Extensions\Console\ExtensionDataKeeper;
use App\Engine\Extensions\Console\ExtensionDataRemover;
use App\Engine\Extensions\Console\ExtensionFilesPrinter;
use App\Engine\Extensions\Console\ExtensionRemovalPrinter;
use App\Engine\Extensions\Console\ExtensionTablesInstaller;
use App\Engine\Extensions\Console\ExtensionTablesKeeper;
use App\Engine\Extensions\Console\ExtensionUpdater;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Fit\ExtensionFit;
use App\Engine\Extensions\Listeners\AnnounceEndedInstall;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Installers\Console\GivenFolderScriptPrinter;
use App\Engine\Instructions\UpdatedInstructionSender;
use App\Engine\Machine\Events\ResourcesApplied;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Presence\Listeners\RecordRunStartSign;
use App\Engine\Pruning\RecordPruner;
use App\Engine\Publishing\Attributes\Publishes;
use App\Engine\Publishing\Jobs\CompareEachPublication;
use App\Engine\Publishing\Listeners\CompareChange;
use App\Engine\Publishing\Listeners\PublishChange;
use App\Engine\Publishing\Listeners\SendEditedInstructions;
use App\Engine\Publishing\Listeners\UpdateFilesAtStart;
use App\Engine\Queue\Console\LinePrinter;
use App\Engine\Queue\QueueReleases;
use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Queue\ReleaseQueueConnector;
use App\Engine\Queue\UniqueJobBus;
use App\Engine\Recordings\Console\EventRecordingRunner;
use App\Engine\Recordings\RecordingInstaller;
use App\Engine\Records\GoneRecordCleaner;
use App\Engine\Reflection;
use App\Engine\Reflection\ReflectorCache;
use App\Engine\RequestLog\Queries\QueryRecorder;
use App\Engine\RequestLog\Queries\SlowQueryReporter;
use App\Engine\Sessions;
use App\Engine\Sessions\AbandonedTurnCleaner;
use App\Engine\Sessions\Console\HookEventListener;
use App\Engine\Sessions\Console\HookHourPrinter;
use App\Engine\Sessions\Console\TurnDispatcherRunner;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\ToolRefused;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\HookReceiptLog;
use App\Engine\Sessions\Hours\HookHourLog;
use App\Engine\Sessions\Listeners\DeleteRecordsOfRetiredActor;
use App\Engine\Sessions\Listeners\RecordRefusedToolCall;
use App\Engine\Sessions\Listeners\RenewHookDatabaseUser;
use App\Engine\Sessions\PreparedStartRegistry;
use App\Engine\Sessions\ReplacedImageCleaner;
use App\Engine\Sessions\TurnOrder;
use App\Engine\Settings;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Setups\Listeners\CompleteWelcomeSetupInTerminal;
use App\Engine\Sharing\Listeners\CloseSharedPagesWhenLinksGoOff;
use App\Engine\Shell\Console\SignalListenerRunner;
use App\Engine\Shell\Events\JournalWorkEnded;
use App\Engine\Shell\Listeners\EndJournalProcess;
use App\Engine\Shell\Listeners\FillRaisedProcessLine;
use App\Engine\Shell\Listeners\RecordShellCall;
use App\Engine\Shell\Listeners\RestartHeldProcesses;
use App\Engine\Shell\Listeners\StopProcessesOfContainer;
use App\Engine\Shell\Listeners\StopProcessesOfEndedRun;
use App\Engine\Shell\Listeners\StopProcessesOfStoppedAgent;
use App\Engine\Shell\ProcessSupervisor;
use App\Engine\Shell\UnreportedProcessFinisher;
use App\Engine\States;
use App\Engine\States\Listeners\MarkCardsStaleAfterUpdate;
use App\Engine\States\Listeners\PrepareStartedRunCard;
use App\Engine\States\Models\ActorFrame;
use App\Engine\States\StackMemory;
use App\Engine\States\StateEventListener;
use App\Engine\States\StateTypeRegistry;
use App\Engine\Updates\Console\BuildCacheChoiceWriter;
use App\Engine\Updates\Console\BuildValueRecorder;
use App\Engine\Updates\Console\GithubKeyPrinter;
use App\Engine\Updates\Console\MigrationHoldCheck;
use App\Engine\Updates\Console\UpdateChangeNotifier;
use App\Engine\Updates\Events\UpdateChanged;
use App\Engine\Updates\Listeners\DivideMemory;
use App\Engine\Updates\Listeners\WriteUpdateSwitch;
use App\Events\ActorLeft;
use App\Events\ActorRetired;
use App\Models\User;
use Closure;
use Illuminate\Bus\BusServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\Looping;
use Illuminate\Queue\Queue;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Laravel\Mcp\Client\OAuth\AuthServerDiscovery;
use Override;
use PDO;

/**
 * Boots the engine and the domains built on it: the bus and its parts, the reflection cache, and each registered
 * domain's migrations, route files and listeners.
 */
final class EngineServiceProvider extends ServiceProvider
{
    /**
     * Just under a day, so the look at the same hour of the next day runs a daily job again.
     */
    private const int DAILY_SECONDS = 86_100;

    /**
     * The middleware every command passes on its way to its handler, in order.
     *
     * @var list<class-string<Bus\Contracts\CommandMiddleware>>
     */
    private const array MIDDLEWARE = [
        BindAuthenticatedActorMiddleware::class,
        RefuseByStackMiddleware::class,
        ValidateDataMiddleware::class,
        ResolveBindingsMiddleware::class,
    ];

    /**
     * The minutes after which a job that did not end counts as cut off, such as by a restart, and runs again.
     */
    private const int LOCK_MINUTES = 10;

    /**
     * The engine parts' migration folders.
     */
    private const array ENGINE_MIGRATIONS = [
        'Actors/migrations',
        'Presence/migrations',
        'Projects/migrations',
        'Publishing/migrations',
        'Setups/migrations',
        'RequestLog/migrations',
        'SystemLog/migrations',
        'DomainSwitches/migrations',
        'Dispatching/migrations',
        'Extensions/migrations',
        'Health/migrations',
        'Records/migrations',
        'Sessions/migrations',
        'Drivers/Accounts/migrations',
        'Drivers/migrations',
        'Settings/migrations',
        'Shell/migrations',
        'States/migrations',
    ];

    /**
     * The engine's own listeners, by the event each handles.
     *
     * @var array<class-string, list<class-string>>
     */
    private const array ENGINE_LISTENERS = [
        HookCalled::class => [RecordShellCall::class],
        DriverRunStarted::class => [
            RecordRunStartSign::class,
            PrepareStartedRunCard::class,
            UpdateFilesAtStart::class,
            CompareChange::class,
            CompleteWelcomeSetupInTerminal::class,
        ],
        DriverRunStopRequested::class => [StopProcessesOfStoppedAgent::class],
        ActorPresenceWentOffline::class => [StopProcessesOfStoppedAgent::class],
        DriverRunEnded::class => [StopProcessesOfEndedRun::class],
        FileChangesRecorded::class => [SendEditedInstructions::class],
        SettingUpdated::class => [
            WriteUpdateSwitch::class,
            DivideMemory::class,
            FillRaisedProcessLine::class,
            CloseSharedPagesWhenLinksGoOff::class,
        ],
        ResourcesApplied::class => [DivideMemory::class],
        ActorLeft::class => [GiveAccountsOfDeletedUser::class],
        ActorRetired::class => [DeleteRecordsOfRetiredActor::class],
        Looping::class => [RecordWorkerHeartbeat::class],
        JournalWorkEnded::class => [EndJournalProcess::class],
        AgentContainerStarted::class => [RestartHeldProcesses::class],
        AgentContainerStopped::class => [StopProcessesOfContainer::class],
        ToolRefused::class => [RecordRefusedToolCall::class],
        UpdateChanged::class => [AnnounceEndedInstall::class],
        MigrationsEnded::class => [RenewHookDatabaseUser::class, MarkCardsStaleAfterUpdate::class],
        NoPendingMigrations::class => [RenewHookDatabaseUser::class, MarkCardsStaleAfterUpdate::class],
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function register(): void
    {
        $this->registerExtensions();
        $this->registerDomains();
        $this->registerReflection();
        $this->registerTexts();
        $this->registerBus();
        $this->registerQueueReleases();

        Connection::resolverFor('pgsql', self::connectionOf(...));
    }

    /**
     * Reads the release this program runs once, at its start, and has the queues on Redis know it.
     */
    private function registerQueueReleases(): void
    {
        $this->app->singleton(QueueReleases::class, self::queueReleasesOf(...));

        $this->app->resolving('queue', self::connectReleaseQueues(...));
    }

    /**
     * The releases, with the commit the installed checkout names.
     */
    private static function queueReleasesOf(Application $app): QueueReleases
    {
        $file = $app->basePath('.installed-commit');
        $files = $app->make(Filesystem::class);
        $release = $files->exists($file) ? Option::fromValue(trim($files->get($file))) : new None();

        return new QueueReleases($release);
    }

    /**
     * Has the Redis queues take jobs by their release.
     *
     * @param  Factory  $queues
     * @param  Application  $app
     * @return void
     */
    private static function connectReleaseQueues(Factory $queues, Application $app): void
    {
        // A test may stand a fake of the contract in for the manager, which takes no connectors.
        if (! $queues instanceof QueueManager) {
            return;
        }

        $queues->addConnector('redis', static fn (): ReleaseQueueConnector => $app->make(ReleaseQueueConnector::class));
    }

    /**
     * The connection to a Postgres database, which holds its queries to the limit on records.
     *
     * @param  PDO|Closure  $pdo
     * @param  string  $database
     * @param  string  $prefix
     * @param  array<string, mixed>  $config
     * @return LimitedConnection
     */
    private static function connectionOf(
        PDO|Closure $pdo,
        string $database,
        string $prefix,
        array $config,
    ): LimitedConnection {
        return new LimitedConnection($pdo, $database, $prefix, $config);
    }

    /**
     * Allows a user ahead of the policy; nothing for anyone else, whom the policy decides about.
     *
     * @param  Contracts\Actor  $actor
     * @param  string  $ability
     * @param  array<int, mixed>  $arguments
     * @return ?bool
     */
    private function allowUser(Contracts\Actor $actor, string $ability, array $arguments): bool|null
    {
        if ($arguments === []) {
            return null;
        }

        if ($this->app->make(UserPermissions::class)->skipsPolicyOf($actor, $arguments[0])) {
            return true;
        }

        return null;
    }

    /**
     * Has the language files loaded with the prompts beside them.
     */
    private function registerTexts(): void
    {
        $this->app->extend('translation.loader', function (FileLoader $loader): TextFileLoader {
            return new TextFileLoader($this->app->make(Filesystem::class), $loader->paths());
        });
    }

    /**
     * Loads the texts and the config of every listed domain, the migrations, routes and pages of those that run, wires the listeners and
     * maps the record types.
     */
    public function boot(DomainRegistry $domains, Domains\Contracts\Journal $journal, Dispatcher $events): void
    {
        $this->app->make(Gate::class)->before($this->allowUser(...));

        $this->bootEngine($events);

        $this->loadFilesOf($domains);

        foreach ($domains->domains() as $domain) {
            $this->bootDomain($domain, $events);
        }

        $types = self::recordTypesOf($journal);

        Relation::enforceMorphMap([
            ...$types,
            'command' => $types['process'],
        ]);

        // After every other part, as it stands before the events they listen to.
        $this->app->make(RecordingInstaller::class)->installRunning();
    }

    /**
     * Loads the texts and the config of every listed domain, and the migrations of those that are installed.
     */
    private function loadFilesOf(DomainRegistry $domains): void
    {
        foreach ($domains->listed() as $listed) {
            $this->loadTextsOf($listed);
            $this->loadSettingsOf($listed);
        }

        foreach ($domains->installable() as $installable) {
            $this->loadMigrationsFrom($installable->migrations());
        }
    }

    /**
     * The record types of every running domain, each name with its class; refused when two domains take one name.
     *
     * @param  Domains\Contracts\Journal  $journal
     * @return array<string, class-string<DomainModel>>
     */
    private static function recordTypesOf(Domains\Contracts\Journal $journal): array
    {
        $recordTypes = [];

        foreach ($journal->models()->all() as $model) {
            $type = $model->recordType->get();

            foreach (Option::fromArraysValue($recordTypes, $type) as $other) {
                throw RecordTypeTaken::by($type, $other->owner, $model->owner);
            }

            $recordTypes[$type] = $model;
        }

        return array_map(static fn (JournalClass $model): string => $model->name, $recordTypes);
    }

    /**
     * Loads the engine parts' migrations and wires the engine's listeners and the states' listeners.
     */
    private function bootEngine(Dispatcher $events): void
    {
        Queue::createPayloadUsing(
            static fn (string $connection, mixed $queue, array $payload): array => TurnOrder::markOf($payload),
        );

        Queue::createPayloadUsing($this->releaseMarkOf(...));

        $this->app->make(QueueReleases::class);

        $engineMigrations = array_map(self::engineFolder(...), self::ENGINE_MIGRATIONS);

        $this->loadMigrationsFrom($engineMigrations);

        $this->listenAll($events, self::ENGINE_LISTENERS);

        $this->app->make(StateEventListener::class)->registerOn($events);

        // It reads the listeners of this dispatcher for as long as the program runs.
        $this->app->make(KeptMessageRule::class);

        $this->app->make(QueryRecorder::class)->registerOn($events);
        $this->app->make(SlowQueryReporter::class)->registerOn($events);
        $this->app->make(QueryLimit::class)->registerOn($events);

        $this->listenForPublishedChanges($events);

        self::countRunningJobs($events);

        self::renewStackMemory($events);
        self::renewUserIds();
        self::renewOwners();

        $this->callAfterResolving(Schedule::class, $this->scheduleEngineJobs(...));

        AuthServerDiscovery::resolveHostsUsing($this->addressesOf(...));

        if ($this->app->runningInConsole()) {
            $this->commands([
                BackgroundRunner::class,
                HookEventListener::class,
                BuildCacheChoiceWriter::class,
                BuildValueRecorder::class,
                EngineRunner::class,
                EventRecordingRunner::class,
                ExtensionCopyComparer::class,
                ExtensionCopySnapshotter::class,
                ExtensionDataKeeper::class,
                ExtensionDataRemover::class,
                ExtensionFilesPrinter::class,
                ExtensionRemovalPrinter::class,
                ExtensionTablesInstaller::class,
                ExtensionTablesKeeper::class,
                ExtensionUpdater::class,
                GithubKeyPrinter::class,
                GivenFolderScriptPrinter::class,
                HookHourPrinter::class,
                LinePrinter::class,
                MigrationHoldCheck::class,
                ReloadedDomainsAnnouncer::class,
                SignalListenerRunner::class,
                TurnDispatcherRunner::class,
                UpdateChangeNotifier::class,
            ]);
        }
    }

    /**
     * What the payload of a job queued on Redis gets for its release.
     *
     * @param  string  $connection
     * @return array<string, string>
     */
    private function releaseMarkOf(string $connection): array
    {
        $settings = $this->app->make('config');

        if ($settings->get("queue.connections.{$connection}.driver") !== 'redis') {
            return [];
        }

        $redis = $this->app->make('redis')->connection($settings->get("queue.connections.{$connection}.connection"));

        return $this->app->make(QueueReleases::class)->markOf($redis);
    }

    /**
     * Keeps count of the queued jobs that run.
     */
    private static function countRunningJobs(Dispatcher $events): void
    {
        $events->listen(JobProcessing::class, static fn () => self::runningJobs()->begin());
        $events->listen([JobProcessed::class, JobExceptionOccurred::class], static fn () => self::runningJobs()->end());
    }

    /**
     * Has the stacks read again when a transaction begins or ends, and keeps them true when a frame comes or goes.
     */
    private static function renewStackMemory(Dispatcher $events): void
    {
        $events->listen(
            [TransactionBeginning::class, TransactionCommitted::class, TransactionRolledBack::class],
            static fn () => self::stackMemory()->clear(),
        );

        ActorFrame::created(self::keepFrame(...));

        ActorFrame::deleted(self::dropFrame(...));
    }

    /**
     * Has the ids of the users read again once a user came or went.
     */
    private static function renewUserIds(): void
    {
        User::created(self::forgetUserIdsAfterCommit(...));

        User::deleted(self::forgetUserIdsAfterCommit(...));
    }

    /**
     * Has it looked up again who owns the journal once a user was changed or deleted.
     */
    private static function renewOwners(): void
    {
        User::updated(self::forgetOwners(...));

        User::deleted(self::forgetOwners(...));
    }

    /**
     * Publishes changed files after each event a domain names as one that changes what agents get.
     */
    private function listenForPublishedChanges(Dispatcher $events): void
    {
        $domains = $this->app->make(Domains\Contracts\Journal::class)->domains()->withAttribute(Publishes::class);

        foreach ($domains->all() as $domain) {
            foreach ($domain->attribute(Publishes::class)->events as $event) {
                $events->listen($event, RequestContainerListener::for(PublishChange::class));
                $events->listen($event, RequestContainerListener::for(CompareChange::class));
            }
        }
    }

    /**
     * Schedules the engine's jobs that run by the clock; the scheduler service runs them, so no turn holds them up.
     */
    private function scheduleEngineJobs(Schedule $schedule): void
    {
        $schedule->call(SetStaleActorsOffline::class)->everyMinute()->name('set-stale-actors-offline');
        $schedule->call(AbandonedTurnCleaner::class)->everyMinute()->name('end-abandoned-turns');
        $schedule->call(EndedContainerCleaner::class)->everyMinute()->name('remove-ended-containers');
        $schedule->call(UnusedImageCleaner::class)->hourly()->name('remove-unused-images');
        $schedule->call(UnreportedProcessFinisher::class)->everyMinute()->name('finish-unreported-processes');

        $schedule->call(ProcessSupervisor::class)->everyMinute()->name('supervise-processes');
        $schedule->call(LeftMessageSender::class)->everyMinute()->name('send-left-messages')->withoutOverlapping(self::LOCK_MINUTES);
        $schedule->call(RecordPruner::class)->everyFiveMinutes()->name('prune-records')->withoutOverlapping(self::LOCK_MINUTES);
        $schedule->call(GoneRecordCleaner::class)->daily()->name('delete-what-names-gone-records');
        $schedule->call(HookReceiptLog::class.'@deleteOld')->hourly()->name('delete-old-hook-receipts');
        $schedule->call(HookEventLog::class.'@deleteOld')->daily()->name('delete-old-hook-events');
        $schedule->call(HookEventLog::class.'@reopenDue')->everyMinute()->name('retry-set-aside-hooks');
        $schedule->call(HookHourLog::class.'@deleteOld')->daily()->name('delete-old-hook-hours');
        $schedule->call(UsageReceiptLog::class.'@deleteOld')->daily()->name('delete-old-usage-receipts');
        $schedule->call(DisposableAttemptLog::class.'@deleteOld')->daily()->name('delete-old-disposable-attempts');

        $schedule->command('queue:prune-failed')->hourly();

        $schedule->call(DisposableUsageRecorder::class)
            ->everyFiveMinutes()
            ->name('count-disposable-usage')
            ->withoutOverlapping(self::LOCK_MINUTES);

        $schedule->call(ReplacedImageCleaner::class)
            ->everyTenMinutes()
            ->name('remove-old-images')
            ->withoutOverlapping(2 * self::LOCK_MINUTES);

        $schedule->call(UpdatedInstructionSender::class)->everyMinute()->name('send-updated-instructions');
        $schedule->call(CompareEachPublication::dispatch(...))->hourly()->name('compare-publications');

        $extensions = $this->app->make(Domains\Contracts\Journal::class)->extensions();

        foreach ($extensions->withAttribute(RunEvery::class)->all() as $job) {
            $minutes = $job->attribute(RunEvery::class)->minutes;

            $event = $schedule->call($this->dispatchScheduledJob(...), ['job' => $job->name])->name($job->name);

            match ($minutes) {
                60 => $event->hourly(),
                1440 => $event->hourly()->when($this->claimDailyRun(?, $job->name)),
                default => $event->cron("*/{$minutes} * * * *"),
            };
        }
    }

    /**
     * Sends a domain's scheduled job to the queue through the job dispatcher, as the command bus sends every job; Laravel's
     * own scheduled job reads queue settings the journal's jobs do not have.
     *
     * @param  QueueingDispatcher  $jobs
     * @param  class-string<ShouldQueue>  $job
     */
    private function dispatchScheduledJob(QueueingDispatcher $jobs, string $job): void
    {
        $jobs->dispatch($this->app->make($job));
    }

    /**
     * Whether a day passed since the last run of a daily job; yes counts as its run, for every scheduler.
     */
    private function claimDailyRun(Repository $cache, string $job): bool
    {
        return $cache->add("daily-job:{$job}", true, self::DAILY_SECONDS);
    }

    /**
     * Loads the texts of a listed domain, also while it is switched off, so the settings can name it.
     */
    private function loadTextsOf(Domain $domain): void
    {
        $this->callAfterResolving('translation.loader', static function (FileLoader $loader) use ($domain): void {
            $loader->addPath(DomainFolder::pathOf($domain).'/lang');
        });
    }

    /**
     * Loads the config files of a listed domain, each under its own name, where it adds to what that name already holds.
     */
    private function loadSettingsOf(Domain $domain): void
    {
        $files = $this->app->make(Filesystem::class)->glob(DomainFolder::pathOf($domain).'/config/*.php');

        foreach ($files as $file) {
            $this->replaceConfigRecursivelyFrom($file, basename($file, '.php'));
        }
    }

    /**
     * The addresses of the host, looked up the way every request of the journal to an outside address does.
     *
     * @param  string  $host
     * @return list<string>
     */
    private function addressesOf(string $host): array
    {
        return $this->app->make(DnsHostResolver::class)->addressesOf($host);
    }

    /**
     * Loads the domain's routes and pages and wires its listeners.
     */
    private function bootDomain(Domain $domain, Dispatcher $events): void
    {
        foreach ($domain->routes() as $routes) {
            Route::middleware(['web', 'auth'])->group($routes);
        }

        $pagePaths = [...config('inertia.pages.paths'), self::pagesOf($domain)];

        config(['inertia.pages.paths' => $pagePaths]);

        $this->listenAll($events, $this->loadedListenersOf($domain));
    }

    /**
     * Makes the classes and the settings of the extensions that are on known, before the domains are read.
     */
    private function registerExtensions(): void
    {
        $loader = $this->app->make(Filesystem::class)->getRequire(base_path('vendor/autoload.php'));

        $config = $this->app->make('config');

        $this->app->make(ExtensionFit::class)->apply($loader, $config);
        $this->app->make(ExtensionList::class)->register($loader, $config);
    }

    /**
     * Binds the registry of enabled domains, the journal that answers what they hold, the registry of their states, the
     * hook log their runs write to and the session starts a request prepared.
     */
    private function registerDomains(): void
    {
        $this->app->singletonIf(DomainClassFacts::class);
        $this->app->singleton(DomainRegistry::class);

        $this->app->singleton(StateTypeRegistry::class);

        $this->app->singleton(Domains\Contracts\Journal::class, Journal::class);

        $this->app->when(DomainRegistry::class)->needs('$classes')->giveConfig('journal.domains', []);
        $this->app->when(DomainRegistry::class)->needs('$coreFolder')->give(base_path('domain/Core'));

        $this->app->bind(HookLog::class, Sessions\RunHookLog::class);
        $this->app->bind(States\Contracts\ToolCallerReader::class, Sessions\ToolCallerReader::class);

        $this->app->scoped(PreparedStartRegistry::class);
        $this->app->scoped(Settings\StoredSettingValues::class);
        $this->app->scoped(Settings\SettingDeclarationRegistry::class);
    }

    /**
     * Binds the cached reflector the bus reads commands and handlers with.
     */
    private function registerReflection(): void
    {
        $this->app->singleton(ReflectorCache::class);
        $this->app->singleton(Reflection\Contracts\ReflectorFactory::class, Reflection\ReflectorFactory::class);
    }

    /**
     * Binds the dispatcher of the jobs, the command bus, the map of its handlers built once per worker, its middleware,
     * and the actor each request acts as.
     */
    private function registerBus(): void
    {
        // Laravel binds its own bus only when one is first asked for, which would take the place of this one.
        $this->app->register(BusServiceProvider::class);

        UniqueJobBus::bindIn($this->app);

        $this->app->singleton(HandlerRegistry::class);
        $this->app->scoped(ResolveBindingsMiddleware::class);

        $this->app->when(CommandBus::class)->needs('$middleware')->give(static fn (): array => self::MIDDLEWARE);

        $this->app->scoped(DataValidator::class);
        $this->app->scoped(MessageCollector::class);
        $this->app->scoped(CurrentActor::class);

        $this->app->alias(CurrentActor::class, Contracts\CurrentActor::class);

        $this->app->bind(Contracts\ActorNameReader::class, ActorNameReader::class);
        $this->app->bind(Contracts\UserReader::class, UserReader::class);

        $this->app->scoped(ActorResolver::class);

        $this->app->alias(ActorResolver::class, Contracts\ActorResolver::class);

        $this->app->scoped(RefusableCommandRegistry::class);
        $this->app->when(CommandBus::class)->needs(LimitedConnection::class)->give('db.connection');

        $this->app->scoped(CommandBus::class);

        $this->app->alias(CommandBus::class, Bus\Contracts\CommandBus::class);
    }

    /**
     * The path of an engine part's folder.
     */
    private static function engineFolder(string $segment): string
    {
        return dirname(__DIR__).'/'.$segment;
    }

    /**
     * The listeners of the domain without those that need a domain that is off.
     *
     * @param  Domain  $domain
     * @return array<class-string, list<class-string>>
     */
    private function loadedListenersOf(Domain $domain): array
    {
        $loads = $this->app->make(DomainRegistry::class)->loads(...);

        return array_map(
            static fn (array $listeners): array => array_values(array_filter($listeners, $loads)),
            $domain->listeners(),
        );
    }

    /**
     * Registers each listener for its event, making the listener when the event is raised.
     *
     * @param  Dispatcher  $events
     * @param  array<class-string, list<class-string>>  $listeners
     */
    private function listenAll(Dispatcher $events, array $listeners): void
    {
        foreach ($listeners as $event => $eventListeners) {
            foreach ($eventListeners as $listener) {
                $events->listen($event, RequestContainerListener::for($listener));
            }
        }
    }

    /**
     * The folder of a domain's Vue pages, under the domain's folder, where Inertia finds the components its pages name.
     */
    private static function pagesOf(Domain $domain): string
    {
        $appPages = substr(resource_path('js/pages'), strlen(base_path()));

        return DomainFolder::pathOf($domain).$appPages;
    }

    /**
     * The count of the queued jobs that run.
     */
    private static function runningJobs(): RunningJobs
    {
        return Container::getInstance()->make(RunningJobs::class);
    }

    /**
     * The stacks kept in memory.
     */
    private static function stackMemory(): StackMemory
    {
        return Container::getInstance()->make(StackMemory::class);
    }

    /**
     * Adds a new frame to the stack kept in memory.
     */
    private static function keepFrame(ActorFrame $frame): void
    {
        // The frame of a cleared stack stands in the place of all others.
        if ($frame->isCleared()) {
            self::stackMemory()->forget($frame->actor_id);

            return;
        }

        self::stackMemory()->change($frame->actor_id, self::framesWith(?, $frame));
    }

    /**
     * Takes a deleted frame out of the stack kept in memory.
     */
    private static function dropFrame(ActorFrame $frame): void
    {
        self::stackMemory()->change($frame->actor_id, self::framesWithout(?, $frame));
    }

    /**
     * The frames with one more at the end.
     *
     * @param  list<ActorFrame>  $frames
     * @param  ActorFrame  $frame
     * @return list<ActorFrame>
     */
    private static function framesWith(array $frames, ActorFrame $frame): array
    {
        return [...$frames, $frame];
    }

    /**
     * The frames without the given one.
     *
     * @param  list<ActorFrame>  $frames
     * @param  ActorFrame  $gone
     * @return list<ActorFrame>
     */
    private static function framesWithout(array $frames, ActorFrame $gone): array
    {
        return array_values(array_filter($frames, static fn (ActorFrame $kept): bool => $kept->id !== $gone->id));
    }

    /**
     * Has the ids of the users read again once the change of the user is committed.
     */
    private static function forgetUserIdsAfterCommit(User $user): void
    {
        $user->getConnection()->afterCommit(self::forgetUserIds(...));
    }

    /**
     * Has the ids of the users read again.
     */
    private static function forgetUserIds(): void
    {
        Container::getInstance()->make(UserReader::class)->forgetIds();
    }

    /**
     * Has it looked up again who owns the journal.
     */
    private static function forgetOwners(): void
    {
        Container::getInstance()->make(JournalOwners::class)->forget();
    }
}
