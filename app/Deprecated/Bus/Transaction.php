<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Models\Support\ConnectionControl;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;

/**
 * Opens a database transaction with its options and runs work in it: the options hold only for that transaction, so
 * nothing is set or reset around it.
 *
 * @deprecated
 */
final readonly class Transaction
{
    private const string NO_LIMIT = '0';

    public function __construct(private DatabaseManager $databases) {}

    /**
     * Runs the work in a transaction of its own, committed once the work returns and rolled back when it throws.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function run(Closure $work, TransactionSetup $options): mixed
    {
        return $this->runOn($this->databases->connection(), $work, $options);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function runOn(ConnectionInterface $connection, Closure $work, TransactionSetup $options): mixed
    {
        return $connection->transaction(fn (): mixed => $this->runWith($connection, $options, $work));
    }

    /**
     * Rolls back every transaction left open on any connection, such as one a failed pass of the engine left behind.
     */
    public function rollBackLeftOpen(): void
    {
        foreach ($this->databases->getConnections() as $connection) {
            if ($this->hasOpenTransaction($connection)) {
                $connection->rollBack(0);
            }
        }
    }

    /**
     * Whether a transaction is open on the connection.
     */
    public function isOpen(): bool
    {
        return $this->depth() > 0;
    }

    /**
     * How many transactions are open on the connection, each savepoint counted as one.
     */
    public function depth(): int
    {
        return $this->databases->connection()->transactionLevel();
    }

    /**
     * The isolation of the open transaction, as the database names it.
     */
    public function isolation(): string
    {
        return ConnectionControl::transactionIsolation($this->databases->connection());
    }

    /**
     * Whether the open transaction waits for a lock only as long as a limit allows.
     */
    public function hasLimits(): bool
    {
        return ConnectionControl::lockTimeout($this->databases->connection()) !== self::NO_LIMIT;
    }

    private function apply(ConnectionInterface $connection, TransactionSetup $options): void
    {
        if ($options->isolation->isDefined()) {
            $level = $options->isolation->get()->value;
            ConnectionControl::setTransactionIsolation($connection, $level, $options->isReadOnly);
        }

        $lockMilliseconds = $options->lockMilliseconds;
        $statementMilliseconds = $options->statementMilliseconds;

        ConnectionControl::setTransactionTimeouts($connection, $lockMilliseconds, $statementMilliseconds);
    }

    private function runWith(ConnectionInterface $connection, TransactionSetup $options, Closure $work): mixed
    {
        $this->apply($connection, $options);

        return $work();
    }

    private function hasOpenTransaction(Connection $connection): bool
    {
        return $connection->transactionLevel() > 0;
    }
}
