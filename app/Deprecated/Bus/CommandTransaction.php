<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\CommandTransaction as CommandTransactionContract;
use App\Deprecated\Bus\Exceptions\CommandTransactionMissing;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use App\Deprecated\Bus\CurrentTransaction;
use App\Deprecated\Bus\Transaction;

/**
 * The bus's own answer: a command runs and the connection is the bus's, inside the transaction the bus opened, which
 * a nested command joins. It never opens, commits or retries a transaction.
 *
 * @deprecated
 */
final readonly class CommandTransaction implements CommandTransactionContract
{
    public function __construct(
        private CurrentTransaction $currentTransaction,
        private ConnectionInterface $database,
        private Transaction $transaction,
    ) {}

    public function assertRunning(Connection $connection): void
    {
        if (
            $this->hasNoCurrentTransaction($connection)
        ) {
            throw CommandTransactionMissing::for((string) $connection->getName());
        }
    }

    private function hasNoCurrentTransaction(Connection $connection): bool
    {
        return ! $this->currentTransaction->isActive()
            || $connection !== $this->database
            || ! $this->transaction->isOpen();
    }
}
