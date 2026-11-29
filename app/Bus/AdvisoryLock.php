<?php

declare(strict_types=1);

namespace App\Bus;

use App\Access\Exceptions\StackLockTimedOut;
use App\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;

/**
 * A PostgreSQL advisory lock on a name, so work that means the same thing runs one at a time: with a transaction open
 * the transaction holds it until it commits or rolls back, and with none the database session holds it for the work.
 */
final readonly class AdvisoryLock
{
    /**
     * The first key of every lock taken by name, so no other advisory lock of the database meets one.
     */
    public const int SPACE = 410_027;

    private const string LOCK_NOT_AVAILABLE = '55P03';

    public function __construct(private DatabaseManager $databases, private StackOperationDeadline $deadline) {}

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

        if ($connection->transactionLevel() > 0) {
            $connection->select('SELECT pg_advisory_xact_lock(?, hashtext(?))', [self::SPACE, $name]);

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
     * @throws StackLockTimedOut
     */
    private function takeSessionLock(Connection $connection, string $name, StackOperationDeadline $deadline): void
    {
        $connection->statement("SET lock_timeout = '{$deadline->lockMilliseconds()}ms'");

        try {
            $connection->select('SELECT pg_advisory_lock(?, hashtext(?))', [self::SPACE, $name]);
        } catch (QueryException $failure) {
            if ($failure->getCode() === self::LOCK_NOT_AVAILABLE) {
                throw StackLockTimedOut::held($deadline->lockMilliseconds(), $failure);
            }

            throw $failure;
        } finally {
            $connection->statement('RESET lock_timeout');
        }
    }

    /**
     * Gives the session lock back; a connection that cannot give it back is disconnected, never reused.
     */
    private function releaseSessionLock(Connection $connection, string $name): void
    {
        $released = $connection->selectOne(
            'SELECT pg_advisory_unlock(?, hashtext(?)) AS released',
            [self::SPACE, $name],
        );

        if ($released?->released !== true) {
            $connection->disconnect();
        }
    }
}
