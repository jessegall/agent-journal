<?php

declare(strict_types=1);

namespace App\Bus;

use App\Support\ActiveEventUnitRegistry;
use Illuminate\Container\Container;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Support\Collection;

final class TransactionObserver extends DatabaseTransactionsManager
{
    public function __construct(private readonly DatabaseTransactionsManager $transactions) {}

    public function begin($connection, $level): void
    {
        $this->transactions->begin($connection, $level);

        if ($this->isOutermostLevel($level)) {
            $this->observe($connection, true);
        }
    }

    /** @return array{} */
    public function commit($connection, $levelBeingCommitted, $newTransactionLevel)
    {
        if ($this->isOutermostCommitComplete($levelBeingCommitted, $newTransactionLevel)) {
            $this->observe($connection, false);
        }

        return $this->transactions->commit($connection, $levelBeingCommitted, $newTransactionLevel);
    }

    public function stageTransactions($connection, $levelBeingCommitted): void
    {
        $this->transactions->stageTransactions($connection, $levelBeingCommitted);
    }

    public function rollback($connection, $newTransactionLevel): void
    {
        $this->transactions->rollback($connection, $newTransactionLevel);
    }

    public function addCallback($callback): void
    {
        $this->transactions->addCallback($callback);
    }

    public function addCallbackForRollback($callback): void
    {
        $this->transactions->addCallbackForRollback($callback);
    }

    public function callbackApplicableTransactions(): Collection
    {
        return $this->transactions->callbackApplicableTransactions();
    }

    public function afterCommitCallbacksShouldBeExecuted($level): bool
    {
        return $this->transactions->afterCommitCallbacksShouldBeExecuted($level);
    }

    public function getPendingTransactions(): Collection
    {
        return $this->transactions->getPendingTransactions();
    }

    public function getCommittedTransactions(): Collection
    {
        return $this->transactions->getCommittedTransactions();
    }

    private function observe(string $name, bool $isBeginning): void
    {
        $app = Container::getInstance();
        $connections = $app->make(DatabaseManager::class)->getConnections();
        $connection = $connections[$name] ?? null;

        if ($connection === null) {
            return;
        }

        $attempt = $app->make(CurrentPhysicalAttempt::class);

        if ($isBeginning) {
            $attempt->recordBegin($connection);

            return;
        }

        $attempt->recordCommit($connection);
        $app->make(ActiveEventUnitRegistry::class)->markCommitted($connection);
    }

    private function isOutermostLevel(int $level): bool
    {
        return $level === 1;
    }

    private function isOutermostCommitComplete(int $levelBeingCommitted, int $newTransactionLevel): bool
    {
        return $levelBeingCommitted === 1 && $newTransactionLevel === 0;
    }
}
