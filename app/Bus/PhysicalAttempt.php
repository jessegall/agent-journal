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
    /**
     * The SQL states of a serialization failure, a deadlock and a unique key taken by another transaction.
     */
    private const array CONFLICT_CODES = [
        '40001',
        '40P01',
        '23505',
    ];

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
        if ($this->isOutermostTransaction()) {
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
        if ($this->didEndAfterCommit($connection)) {
            $this->observed = EffectOutcome::Committed;
        }
    }

    public function observeRollback(Connection $connection): void
    {
        if ($this->didEndBeforeCommit($connection)) {
            $this->observed = EffectOutcome::RolledBack;
        }
    }

    public function outcomeAfterFailure(Throwable $failure): EffectOutcome
    {
        if ($this->observed !== EffectOutcome::Unknown) {
            return $this->observed;
        }

        if ($this->hasRefusedCommit($failure)) {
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
        if ($this->hasNoUsableTransaction()) {
            throw EffectRefused::for($step, 'the physical transaction is no longer open');
        }

        if ($this->hasReadOnlyTransaction($this->connection)) {
            throw EffectRefused::for($step, 'the transaction is read only');
        }
    }

    public static function isConflict(Throwable $failure): bool
    {
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            if (self::isConflictFailure($cause)) {
                return true;
            }
        }

        return false;
    }

    private static function isDatabaseConflict(Throwable $failure): bool
    {
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            if (self::isPdoConflict($cause)) {
                return true;
            }

        }

        return false;
    }

    private static function isCommitRejection(Throwable $failure): bool
    {
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            if (self::hasPdoCommitRefusal($cause)) {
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

    /** @phpstan-assert-if-true =\Illuminate\Database\Connection $this->connection */
    private function isOutermostTransaction(): bool
    {
        return $this->isOuter && $this->connection instanceof Connection && $this->transaction->depth() === 1;
    }

    private function didEndAfterCommit(Connection $connection): bool
    {
        return $this->hasReachedCommit && $this->endedOn($connection);
    }

    private function didEndBeforeCommit(Connection $connection): bool
    {
        return $this->observed === EffectOutcome::Unknown && ! $this->hasReachedCommit && $this->endedOn($connection);
    }

    /** @phpstan-assert-if-true =\Illuminate\Database\Connection $this->connection */
    private function hasRefusedCommit(Throwable $failure): bool
    {
        return $this->hasReachedCommit && $this->connection instanceof Connection
            && $this->endedOn($this->connection) && self::isCommitRejection($failure);
    }

    /**
     * @phpstan-assert-if-false =\Illuminate\Database\Connection $this->connection
     * @phpstan-assert-if-false !=null $this->pdo
     */
    private function hasNoUsableTransaction(): bool
    {
        return ! $this->connection instanceof Connection || $this->pdo === null
            || $this->connection->getRawPdo() !== $this->pdo || $this->transaction->depth() !== 1
            || ! $this->pdo->inTransaction();
    }

    private function hasReadOnlyTransaction(Connection $connection): bool
    {
        return $connection->getDriverName() === 'pgsql'
            && $connection->scalar('SHOW transaction_read_only', [], false) !== 'off';
    }

    /** @phpstan-assert-if-false !=\App\Bus\Contracts\RetriedConflict $cause */
    private static function isConflictFailure(Throwable $cause): bool
    {
        return $cause instanceof RetriedConflict || $cause instanceof DeadlockException || self::isDatabaseConflict($cause);
    }

    /**
     * Whether the cause is a serialization failure, a deadlock, or a key another transaction took first, which the
     * next attempt finds when it asks whether the row is there.
     *
     * @phpstan-assert-if-true =\PDOException $cause
     */
    private static function isPdoConflict(Throwable $cause): bool
    {
        return $cause instanceof PDOException && in_array((string) $cause->getCode(), self::CONFLICT_CODES, true);
    }

    /** @phpstan-assert-if-true =\PDOException $cause */
    private static function hasPdoCommitRefusal(Throwable $cause): bool
    {
        return $cause instanceof PDOException && self::isDatabaseConflict($cause)
            && array_any($cause->getTrace(), self::isPdoCommit(...));
    }
}
