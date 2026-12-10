<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Bus\AcceptedReceipt;
use App\Deprecated\Bus\AdvisoryLock;
use App\Deprecated\Bus\CommandEnd;
use App\Deprecated\Bus\CommandOriginValidatorSupplier;
use App\Deprecated\Bus\CommandTransaction;
use App\Deprecated\Bus\CommittedListenerFailureReporter;
use App\Deprecated\Bus\Contracts\AdvisoryLock as AdvisoryLockContract;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\CommandEnd as CommandEndContract;
use App\Deprecated\Bus\Contracts\CommandFactCollector;
use App\Deprecated\Bus\Contracts\CommandTransaction as CommandTransactionContract;
use App\Deprecated\Bus\Contracts\CommittedListenerFailureReporter as CommittedListenerFailuresContract;
use App\Deprecated\Bus\Contracts\Events\FactStaging;
use App\Deprecated\Bus\Contracts\GuardedCommandBus;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher as JournalCommandsContract;
use App\Deprecated\Bus\Contracts\OuterTransactionOwner as OuterTransactionOwnerContract;
use App\Deprecated\Bus\Contracts\OwnerCommandDispatcher as OwnerCommandsContract;
use App\Deprecated\Bus\Contracts\Refusals\RefusalMapper as RefusalMapperContract;
use App\Deprecated\Bus\Contracts\RequestKey as RequestKeyContract;
use App\Deprecated\Bus\Contracts\Work\UnitOfWork;
use App\Deprecated\Bus\CurrentTransaction;
use App\Deprecated\Bus\DispatcherFactStaging;
use App\Deprecated\Bus\EventUnitCapture;
use App\Deprecated\Bus\EventUnitLifecycle;
use App\Deprecated\Bus\FactCodecRegistry;
use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Bus\LaravelCommandBus;
use App\Deprecated\Bus\MiddlewareRunner;
use App\Deprecated\Bus\OuterTransactionOwner;
use App\Deprecated\Bus\OutsideCommandAllowance;
use App\Deprecated\Bus\OwnerCommandDispatcher;
use App\Deprecated\Bus\Publication;
use App\Deprecated\Bus\RefusalMapper;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Bus\TransactionObserver;
use App\Deprecated\Records\Commands\DeliverDueFacts\DeliverDueFactsCommand;
use App\Deprecated\Records\Commands\PruneModels\PruneModelsCommand;
use App\Deprecated\Shell\Commands\ExpireReceipts\ExpireReceiptsCommand;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use App\Deprecated\Support\CommandRegistry;
use App\Deprecated\Support\Reads\Contracts\RecordCapture;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the command bus for each request, and refuses any transaction a handler or middleware opens itself while a
 * command runs: the bus opens the one transaction.
 *
 * @deprecated
 */
final class CommandBusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->bindReceiptsAndRefusals();
        $this->bindFactDelivery();
        $this->app->scoped(CommandTransactionContract::class, CommandTransaction::class);
        $this->app->bind(AdvisoryLockContract::class, AdvisoryLock::class);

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
        self::refuseExplicitTransactionsOn($databases->connection());

        $events->listen(
            ConnectionEstablished::class,
            static fn (ConnectionEstablished $event) => self::refuseExplicitTransactionsOn($event->connection),
        );
    }

    private static function observeTransactions(DatabaseTransactionsManager $transactions): TransactionObserver
    {
        return new TransactionObserver($transactions);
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
        $origins = $app->make(CommandOriginValidatorSupplier::class);
        $middleware = $app->make(MiddlewareRunner::class);

        return LaravelCommandBus::forRequest($app, $registry, $origins, $middleware);
    }

    /**
     * Every minute the durable deliveries that are due are handed over again, and those no longer needed forgotten.
     */
    private function scheduleFactDeliveries(Schedule $schedule): void
    {
        $schedule->call($this->deliverDueFacts(...))
            ->everyMinute()
            ->name('durable fact deliveries')
            ->withoutOverlapping();

        $schedule->call($this->expireReceipts(...))
            ->everyMinute()
            ->name('receipt expiry')
            ->withoutOverlapping();

        $schedule->call(fn (JournalCommandDispatcher $commands) => $commands->run('model prune', new PruneModelsCommand()))
            ->everyMinute()
            ->name('prune models')
            ->withoutOverlapping();
    }

    private function bindReceiptsAndRefusals(): void
    {
        $this->app->alias(RequestKey::class, RequestKeyContract::class);
        $this->app->bind(CommandEndContract::class, CommandEnd::class);
        $this->app->bind(RefusalMapperContract::class, RefusalMapper::class);
        $this->app->bind(OwnerCommandsContract::class, OwnerCommandDispatcher::class);
        $this->app->scoped(AcceptedReceipt::class);
    }

    private function bindFactDelivery(): void
    {
        $this->app->bindIf(FactStaging::class, DispatcherFactStaging::class);
        $this->app->singleton(OutsideCommandAllowance::class);
        $this->app->singleton(OuterTransactionOwnerContract::class, OuterTransactionOwner::class);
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
    }

    private function deliverDueFacts(JournalCommandDispatcher $commands): void
    {
        $commands->run('fact delivery', new DeliverDueFactsCommand());
    }

    private function expireReceipts(JournalCommandDispatcher $commands): void
    {
        $commands->run('receipt expiry', new ExpireReceiptsCommand());
    }
}
