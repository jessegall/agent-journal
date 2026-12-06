<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\OperationRepository as OperationResolverContract;
use App\Access\Repositories\OperationRepository;
use App\Bus\AcceptedReceipt;
use App\Bus\CommandEnd;
use App\Bus\CommandOriginCheckSupplier;
use App\Bus\CommandStopClock;
use App\Bus\CommandTransaction;
use App\Bus\CommittedListenerFailureReporter;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandEnd as CommandEndContract;
use App\Bus\Contracts\CommandFactCollector;
use App\Bus\Contracts\CommandStopClock as CommandStopsContract;
use App\Bus\Contracts\CommandTransaction as CommandTransactionContract;
use App\Bus\Contracts\CommittedListenerFailureReporter as CommittedListenerFailuresContract;
use App\Bus\Contracts\Events\FactStaging;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Contracts\JournalCommandDispatcher as JournalCommandsContract;
use App\Bus\Contracts\OwnerCommandDispatcher as OwnerCommandsContract;
use App\Bus\Contracts\Refusals\RefusalMapper as RefusalMapperContract;
use App\Bus\Contracts\RequestKey as RequestKeyContract;
use App\Bus\Contracts\Work\UnitOfWork;
use App\Bus\CurrentPhysicalAttempt;
use App\Bus\CurrentTransaction;
use App\Bus\DispatcherFactStaging;
use App\Bus\Effects\CurrentEffectStack;
use App\Bus\EventUnitCapture;
use App\Bus\EventUnitLifecycle;
use App\Bus\FactCodecRegistry;
use App\Bus\Routines\RoutineRegistry;
use App\Bus\JournalCommandDispatcher;
use App\Bus\LaravelCommandBus;
use App\Bus\MiddlewareRunner;
use App\Bus\OuterTransactionOwner;
use App\Bus\OutsideCommandAllowance;
use App\Bus\OwnerCommandDispatcher;
use App\Bus\PendingFactDeliverer;
use App\Bus\Publication;
use App\Bus\RefusalMapper;
use App\Bus\RequestKey;
use App\Bus\TransactionObserver;
use App\Bus\TrustedChildren;
use App\Console\Commands\PruneReceiptsCommand;
use App\CoreCommandCatalogue;
use App\Records\Models\PendingFactDelivery;
use App\Support\ActiveEventUnitRegistry;
use App\Support\CommandRegistry;
use App\Support\Reads\Contracts\RecordCapture;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\Events\TransactionRolledBack;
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
        $this->app->alias(CommandStopClock::class, CommandStopsContract::class);

        $this->app->singleton(RoutineRegistry::class);
        $this->bindCommandBus();
        $this->app->extend('db.transactions', self::observeTransactions(...));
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

        $events->listen(TransactionRolledBack::class, self::observeRollback(...));

        // The audited child edges are checked once the commands are registered, so a bad edge stops the boot.
        $this->app->booted(fn () => $this->app->make(TrustedChildren::class));
    }

    private static function observeTransactions(DatabaseTransactionsManager $transactions): TransactionObserver
    {
        return new TransactionObserver($transactions);
    }

    private static function observeRollback(TransactionRolledBack $event): void
    {
        Container::getInstance()->make(CurrentPhysicalAttempt::class)->recordRollback($event->connection);
    }

    private static function refuseExplicitTransactionsOn(Connection $connection): void
    {
        // Resolved on each call, never captured: under Octane each request has its own CurrentTransaction.
        $connection->beforeExecuting(
            static fn () => Container::getInstance()->make(CurrentEffectStack::class)->assertOutsideSettlement(),
        );

        $connection->beforeStartingTransaction(
            static fn () => Container::getInstance()->make(CurrentEffectStack::class)->assertOutsideSettlement(),
        );

        $connection->beforeStartingTransaction(
            static fn () => Container::getInstance()->make(CurrentTransaction::class)->assertNoExplicitTransaction(),
        );
    }

    private function commandBus(Container $app): LaravelCommandBus
    {
        $registry = $app->make(CommandRegistry::class);
        $origins = $app->make(CommandOriginCheckSupplier::class);
        $middleware = $app->make(MiddlewareRunner::class);

        return LaravelCommandBus::forRequest($app, $registry, $origins, $middleware);
    }

    /**
     * Every minute the durable deliveries that are due are handed over again, and those no longer needed forgotten.
     */
    private function scheduleFactDeliveries(Schedule $schedule): void
    {
        $schedule->call(fn (PendingFactDeliverer $deliveries) => $deliveries->deliverDue(self::DUE_DELIVERIES))
            ->everyMinute()
            ->name('durable fact deliveries')
            ->withoutOverlapping();

        $schedule->command('model:prune', ['--model' => [PendingFactDelivery::class]])->daily();
    }

    private function bindReceiptsAndRefusals(): void
    {
        $this->app->alias(RequestKey::class, RequestKeyContract::class);
        $this->app->bind(CommandEndContract::class, CommandEnd::class);
        $this->app->bind(OperationResolverContract::class, OperationRepository::class);
        $this->app->bind(RefusalMapperContract::class, RefusalMapper::class);
        $this->app->bind(OwnerCommandsContract::class, OwnerCommandDispatcher::class);
        $this->app->scoped(AcceptedReceipt::class);
    }

    private function bindFactDelivery(): void
    {
        $this->app->bindIf(FactStaging::class, DispatcherFactStaging::class);
        $this->app->singleton(OutsideCommandAllowance::class);
        $this->app->singleton(OuterTransactionOwner::class);
        $this->app->singleton(FactCodecRegistry::class);
        $this->app->scoped(ActiveEventUnitRegistry::class);
        $this->app->bind(RecordCapture::class, EventUnitCapture::class);
        $this->app->bind(CommandFactCollector::class, EventUnitLifecycle::class);
        $this->app->bind(JournalCommandsContract::class, JournalCommandDispatcher::class);
        $this->app->bind(UnitOfWork::class, EventUnitLifecycle::class);
        $this->app->scoped(Publication::class);
        $this->app->scoped(CommittedListenerFailuresContract::class, CommittedListenerFailureReporter::class);
    }

    private function bindCommandBus(): void
    {
        $this->app->scoped(LaravelCommandBus::class, $this->commandBus(...));

        $this->app->alias(LaravelCommandBus::class, CommandBus::class);
        $this->app->alias(LaravelCommandBus::class, GuardedCommandBus::class);

        $this->app->singleton(
            TrustedChildren::class,
            fn ($app) => TrustedChildren::checked(CoreCommandCatalogue::trustedChildren(), $app->make(CommandRegistry::class)),
        );
    }
}
