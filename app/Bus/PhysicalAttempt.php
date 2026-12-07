<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\RetriedConflict;
use App\Bus\Effects\Exceptions\EffectRefused;
use App\Bus\Enums\EffectOutcome;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DeadlockException;
use PDO;
use PDOException;
use Throwable;

final class PhysicalAttempt
{
    private PDO|null $pdo = null;

    private EffectOutcome $observed = EffectOutcome::Unknown;

    private bool $hasReachedCommit = false;

    private Throwable|null $workFailure = null;

    public readonly bool $isOuter;

    public function __construct(public readonly ConnectionInterface $connection, private readonly Transaction $transaction)
    {
        $this->isOuter = ! $transaction->isOpen();
    }

    public function open(): void
    {
        if ($this->isOuter && $this->connection instanceof Connection && $this->transaction->depth() === 1) {
            $this->pdo = $this->connection->getPdo();
        }
    }

    public function markCommitting(): void
    {
        $this->hasReachedCommit = true;
    }

    public function recordWorkFailure(Throwable $failure): void
    {
        $this->workFailure = $failure;
    }

    public function observeCommit(Connection $connection): void
    {
        if ($this->hasReachedCommit && $this->endedOn($connection)) {
            $this->observed = EffectOutcome::Committed;
        }
    }

    public function observeRollback(Connection $connection): void
    {
        if ($this->observed === EffectOutcome::Unknown && ! $this->hasReachedCommit && $this->endedOn($connection)) {
            $this->observed = EffectOutcome::RolledBack;
        }
    }

    public function outcomeAfterFailure(Throwable $failure): EffectOutcome
    {
        if ($this->observed !== EffectOutcome::Unknown) {
            return $this->observed;
        }

        if ($this->hasReachedCommit && $this->connection instanceof Connection
            && $this->endedOn($this->connection) && self::isCommitRejection($failure)) {
            return EffectOutcome::RolledBack;
        }

        return EffectOutcome::Unknown;
    }

    public function rootFailure(Throwable $caught): Throwable
    {
        return $this->workFailure ?? $caught;
    }

    public function assertWritable(string $step): void
    {
        if (! $this->connection instanceof Connection || $this->pdo === null
            || $this->connection->getRawPdo() !== $this->pdo || $this->transaction->depth() !== 1
            || ! $this->pdo->inTransaction()) {
            throw EffectRefused::for($step, 'the physical transaction is no longer open');
        }

        if ($this->connection->getDriverName() === 'pgsql'
            && $this->connection->scalar('SHOW transaction_read_only', [], false) !== 'off') {
            throw EffectRefused::for($step, 'the transaction is read only');
        }
    }

    public static function isConflict(Throwable $failure): bool
    {
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof RetriedConflict || $cause instanceof DeadlockException || self::isDatabaseConflict($cause)) {
                return true;
            }
        }

        return false;
    }

    private static function isDatabaseConflict(Throwable $failure): bool
    {
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof PDOException && in_array((string) $cause->getCode(), ['40001', '40P01'], true)) {
                return true;
            }

        }

        return false;
    }

    private static function isCommitRejection(Throwable $failure): bool
    {
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof PDOException && self::isDatabaseConflict($cause)
                && array_any($cause->getTrace(), self::isPdoCommit(...))) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $frame */
    private static function isPdoCommit(array $frame): bool
    {
        return ($frame['class'] ?? null) === PDO::class && $frame['function'] === 'commit';
    }

    private function endedOn(Connection $connection): bool
    {
        return $connection === $this->connection && $this->pdo !== null
            && $connection->getRawPdo() === $this->pdo && ! $this->transaction->isOpen()
            && ! $this->pdo->inTransaction();
    }
}
