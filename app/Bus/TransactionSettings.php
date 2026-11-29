<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Enums\TransactionIsolation;
use App\Support\StackOperationDeadline;
use Illuminate\Database\DatabaseManager;

/**
 * The settings of the open transaction, set and read in one place: its isolation, and how long it waits for a lock and
 * lets a statement run.
 */
final readonly class TransactionSettings
{
    private const string NO_LIMIT = '0';

    public function __construct(private DatabaseManager $databases) {}

    public function isolate(TransactionIsolation $isolation): void
    {
        $this->databases->connection()->statement('SET TRANSACTION ISOLATION LEVEL '.strtoupper($isolation->value));
    }

    /**
     * Isolates the transaction for reading only: every read sees one snapshot, and a write is refused.
     */
    public function isolateForReading(): void
    {
        $this->databases->connection()->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
    }

    /**
     * Limits the lock wait and each statement to what the deadline allows.
     */
    public function limit(StackOperationDeadline $deadline): void
    {
        $this->limitTo($deadline->lockMilliseconds(), $deadline->milliseconds);
    }

    public function limitTo(int $lockMilliseconds, int $statementMilliseconds): void
    {
        $connection = $this->databases->connection();
        $connection->statement("SET LOCAL lock_timeout = '{$lockMilliseconds}ms'");
        $connection->statement("SET LOCAL statement_timeout = '{$statementMilliseconds}ms'");
    }

    public function limitStatements(int $milliseconds): void
    {
        $this->databases->connection()->statement("SET LOCAL statement_timeout = '{$milliseconds}ms'");
    }

    /**
     * The isolation of the open transaction, as the database names it.
     */
    public function isolation(): string
    {
        return (string) $this->databases->connection()->scalar('SHOW transaction_isolation');
    }

    public function hasLimits(): bool
    {
        return $this->databases->connection()->scalar("SELECT current_setting('lock_timeout')") !== self::NO_LIMIT;
    }
}
