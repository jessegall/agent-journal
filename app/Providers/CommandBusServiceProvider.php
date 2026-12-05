<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\OperationRepository as OperationResolverContract;
use App\Access\Repositories\OperationRepository;
use App\Bus\AcceptedReceipt;
use App\Bus\CallerReceipts;
use App\Bus\CommandEnd;
use App\Bus\CommandOriginChecks;
use App\Bus\CommandStops;
use App\Bus\CommandTransaction;
use App\Bus\CommittedListenerFailures;
use App\Bus\Contracts\CallerReceipts as CallerReceiptsContract;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandEnd as CommandEndContract;
use App\Bus\Contracts\CommandFacts;
use App\Bus\Contracts\CommandStops as CommandStopsContract;
use App\Bus\Contracts\CommandTransaction as CommandTransactionContract;
use App\Bus\Contracts\CommittedListenerFailures as CommittedListenerFailuresContract;
use App\Bus\Contracts\Events\FactStaging;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Contracts\JournalCommands as JournalCommandsContract;
use App\Bus\Contracts\OwnerCommands as OwnerCommandsContract;
use App\Bus\Contracts\Refusals\RefusalMapper as RefusalMapperContract;
use App\Bus\Contracts\RequestKey as RequestKeyContract;
use App\Bus\Contracts\Work\UnitOfWork;
use App\Bus\CurrentTransaction;
use App\Bus\DispatcherFactStaging;
use App\Bus\EventUnitCapture;
use App\Bus\EventUnitLifecycle;
use App\Bus\FactCodecs;
use App\Bus\JournalCommands;
use App\Bus\LaravelCommandBus;
use App\Bus\MiddlewareRunner;
use App\Bus\OuterTransactionOwner;
use App\Bus\OutsideCommandAllowance;
use App\Bus\OwnerCommands;
use App\Bus\PendingFactDeliveries;
use App\Bus\Publication;
use App\Bus\RefusalMapper;
use App\Bus\RequestKey;
use App\Bus\TrustedChildren;
use App\Console\Commands\PruneReceiptsCommand;
use App\CoreCommands;
use App\Records\Models\PendingFactDelivery;
use App\Support\ActiveEventUnits;
use App\Support\CommandRegistry;
use App\Support\Reads\Contracts\RecordCapture;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the command bus for each request, and refuses any transaction a handler or middleware opens itself while a
 * command runs: the bus opens the one transaction.
 */
final class CommandBusServiceProvider extends ServiceProvider
{
    private const int DUE_DELIVERIES = 100;

    public function register(): void
    {
        $this->bindReceiptsAndRefusals();
        $this->bindFactDelivery();
        $this->app->scoped(CommandTransactionContract::class, CommandTransaction::class);
        $this->app->alias(CommandStops::class, CommandStopsContract::class);

        $this->bindCommandBus();
    }

    /**
     * Guards the connection already open and every connection opened later, such as one made again after a purge or
     * a reconnect.
     */
    public function boot(DatabaseManager $databases, Dispatcher $events): void
    {
        $this->callAfterResolving(Schedule::class, $this->scheduleFactDeliveries(...));
        $this->commands([PruneReceiptsCommand::class]);
        self::refuseExplicitTransactionsOn($databases->connection());

        $events->listen(
            ConnectionEstablished::class,
            static fn (ConnectionEstablished $event) => self::refuseExplicitTransactionsOn($event->connection),
        );

        // The audited child edges are checked once the commands are registered, so a bad edge stops the boot.
        $this->app->booted(fn () => $this->app->make(TrustedChildren::class));
    }

    private static function refuseExplicitTransactionsOn(Connection $connection): void
    {
        // Resolved on each call, never captured: under Octane each request has its own CurrentTransaction.
        $connection->beforeStartingTransaction(
            static fn () => Container::getInstance()->make(CurrentTransaction::class)->assertNoExplicitTransaction(),
        );
    }

    private function commandBus(Container $app): LaravelCommandBus
    {
        $registry = $app->make(CommandRegistry::class);
        $origins = $app->make(CommandOriginChecks::class);
        $middleware = $app->make(MiddlewareRunner::class);

        return LaravelCommandBus::forRequest($app, $registry, $origins, $middleware);
    }

    /**
     * Every minute the durable deliveries that are due are handed over again, and those no longer needed forgotten.
     */
    private function scheduleFactDeliveries(Schedule $schedule): void
    {
        $schedule->call(fn (PendingFactDeliveries $deliveries) => $deliveries->deliverDue(self::DUE_DELIVERIES))
            ->everyMinute()
            ->name('durable fact deliveries')
            ->withoutOverlapping();

        $schedule->command('model:prune', ['--model' => [PendingFactDelivery::class]])->daily();
    }

    private function bindReceiptsAndRefusals(): void
    {
        $this->app->alias(RequestKey::class, RequestKeyContract::class);
        $this->app->bind(CallerReceiptsContract::class, CallerReceipts::class);
        $this->app->bind(CommandEndContract::class, CommandEnd::class);
        $this->app->bind(OperationResolverContract::class, OperationRepository::class);
        $this->app->bind(RefusalMapperContract::class, RefusalMapper::class);
        $this->app->bind(OwnerCommandsContract::class, OwnerCommands::class);
        $this->app->scoped(AcceptedReceipt::class);
    }

    private function bindFactDelivery(): void
    {
        $this->app->bindIf(FactStaging::class, DispatcherFactStaging::class);
        $this->app->singleton(OutsideCommandAllowance::class);
        $this->app->singleton(OuterTransactionOwner::class);
        $this->app->singleton(FactCodecs::class);
        $this->app->scoped(ActiveEventUnits::class);
        $this->app->bind(RecordCapture::class, EventUnitCapture::class);
        $this->app->bind(CommandFacts::class, EventUnitLifecycle::class);
        $this->app->bind(JournalCommandsContract::class, JournalCommands::class);
        $this->app->bind(UnitOfWork::class, EventUnitLifecycle::class);
        $this->app->scoped(Publication::class);
        $this->app->scoped(CommittedListenerFailuresContract::class, CommittedListenerFailures::class);
    }

    private function bindCommandBus(): void
    {
        $this->app->scoped(LaravelCommandBus::class, $this->commandBus(...));

        $this->app->alias(LaravelCommandBus::class, CommandBus::class);
        $this->app->alias(LaravelCommandBus::class, GuardedCommandBus::class);

        $this->app->singleton(
            TrustedChildren::class,
            fn ($app) => TrustedChildren::checked(CoreCommands::trustedChildren(), $app->make(CommandRegistry::class)),
        );
    }
}
