<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommandTransaction as CommandTransactionContract;
use App\Bus\Exceptions\CommandTransactionMissing;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;

/**
 * The bus's own answer: a command runs and the connection is the bus's, inside the transaction the bus opened, which
 * a nested command joins. It never opens, commits or retries a transaction.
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

    private function hasNoCurrentTransaction(\Illuminate\Database\Connection $connection): bool
    {
        return ! $this->currentTransaction->isActive()
            || $connection !== $this->database
            || ! $this->transaction->isOpen();
    }
}
