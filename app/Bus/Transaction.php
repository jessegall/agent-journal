<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Dtos\TransactionOptions;
use App\Bus\Enums\TransactionIsolation;
use Closure;
use Illuminate\Database\DatabaseManager;

/**
 * Opens a database transaction with its options and runs work in it: the options hold only for that transaction, so
 * nothing is set or reset around it.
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
    public function run(Closure $work, TransactionOptions $options): mixed
    {
        return $this->databases->connection()->transaction(fn (): mixed => $this->runWith($options, $work));
    }

    /**
     * Rolls back every transaction left open on any connection, such as one a failed pass of the engine left behind.
     */
    public function rollBackLeftOpen(): void
    {
        foreach ($this->databases->getConnections() as $connection) {
            if ($connection->transactionLevel() > 0) {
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
        return (string) $this->databases->connection()->scalar('SHOW transaction_isolation');
    }

    /**
     * Whether the open transaction waits for a lock only as long as a limit allows.
     */
    public function hasLimits(): bool
    {
        return $this->databases->connection()->scalar("SELECT current_setting('lock_timeout')") !== self::NO_LIMIT;
    }

    private function apply(TransactionOptions $options): void
    {
        $connection = $this->databases->connection();

        $options->isolation->forAll(fn (TransactionIsolation $isolation) => $connection->statement(
            'SET TRANSACTION ISOLATION LEVEL '.strtoupper($isolation->value).($options->isReadOnly ? ' READ ONLY' : ''),
        ));

        $connection->statement("SET LOCAL lock_timeout = '{$options->lockMilliseconds}ms'");
        $connection->statement("SET LOCAL statement_timeout = '{$options->statementMilliseconds}ms'");
    }

    private function runWith(TransactionOptions $options, Closure $work): mixed
    {
        $this->apply($options);

        return $work();
    }
}
