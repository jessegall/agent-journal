<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Access\Exceptions\StackLockTimedOut;
use App\Deprecated\Bus\Contracts\AdvisoryLock as AdvisoryLockContract;
use App\Deprecated\Models\Support\ConnectionControl;
use App\Deprecated\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use App\Deprecated\Bus\Transaction;

/**
 * A PostgreSQL advisory lock on a name, so the work of every holder of one name runs one at a time: with a transaction
 * open the transaction holds it until it commits or rolls back, and with none the database session holds it for the
 * work.
 *
 * @deprecated
 */
final readonly class AdvisoryLock implements AdvisoryLockContract
{
    /**
     * The first key of every lock taken by name, so no other advisory lock of the database meets one.
     */
    public const int SPACE = 410_027;

    private const string LOCK_NOT_AVAILABLE = '55P03';

    public function __construct(
        private DatabaseManager $databases,
        private StackOperationDeadline $deadline,
        private Transaction $transaction,
    ) {}

    /**
     * Runs the work under the lock, waiting for it no longer than the operation's deadline allows.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws StackLockTimedOut
     */
    public function lock(string $name, Closure $work): mixed
    {
        return $this->lockWithin($name, $this->deadline, $work);
    }

    /**
     * Runs the work under the lock of every name, taken in sorted order so two holders of the same names never wait on
     * each other.
     *
     * @template TResult
     *
     * @param  list<string>  $names
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws StackLockTimedOut
     */
    public function lockAll(array $names, Closure $work): mixed
    {
        $unique = array_unique($names);
        $ordered = array_values($unique);
        rsort($ordered);

        return $this->lockedInOrder(array_reverse($ordered), $work);
    }

    /**
     * Runs the work under the lock, waiting for it no longer than the deadline allows.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws StackLockTimedOut
     */
    public function lockWithin(string $name, StackOperationDeadline $deadline, Closure $work): mixed
    {
        $connection = $this->databases->connection();

        if ($this->transaction->isOpen()) {
            ConnectionControl::takeTransactionAdvisoryLock($connection, self::SPACE, $name);

            return $work();
        }

        $this->takeSessionLock($connection, $name, $deadline);

        try {
            return $work();
        } finally {
            $this->releaseSessionLock($connection, $name);
        }
    }

    /**
     * Takes the session lock, waiting for it no longer than the deadline allows; the wait's limit is the session's
     * own, so it is set for this one statement and reset after it.
     *
     * @throws StackLockTimedOut
     */
    private function takeSessionLock(Connection $connection, string $name, StackOperationDeadline $deadline): void
    {
        ConnectionControl::setLockTimeout($connection, $deadline->lockMilliseconds());

        try {
            ConnectionControl::takeNamedAdvisoryLock($connection, self::SPACE, $name);
        } catch (QueryException $failure) {
            if ($failure->getCode() === self::LOCK_NOT_AVAILABLE) {
                throw StackLockTimedOut::locked($deadline->lockMilliseconds(), $failure);
            }

            throw $failure;
        } finally {
            ConnectionControl::resetLockTimeout($connection);
        }
    }

    /**
     * Gives the session lock back; a connection that cannot give it back is disconnected, never reused.
     */
    private function releaseSessionLock(Connection $connection, string $name): void
    {
        if (! ConnectionControl::releaseNamedAdvisoryLock($connection, self::SPACE, $name)) {
            $connection->disconnect();
        }
    }

    /**
     * Takes the first of the locks around the rest, then runs the work holding every one.
     *
     * @template TResult
     *
     * @param  list<string>  $names
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function lockedInOrder(array $names, Closure $work): mixed
    {
        if (! $this->hasNames($names)) {
            return $work();
        }

        $rest = array_slice($names, 1);

        return $this->lock($names[0], fn () => $this->lockedInOrder($rest, $work));
    }

    /**
     * @param  array<array-key, mixed>  $names
     *
     * @phpstan-assert-if-true !array{} $names
     */
    private function hasNames(array $names): bool
    {
        return $names !== [];
    }
}
