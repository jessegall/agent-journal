<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use Illuminate\Database\ConnectionInterface;

/**
 * The control of a database connection that Eloquent has no words for: its lock and statement timeouts, a
 * transaction's isolation, and advisory locks, each as the one statement that sets or asks it.
 *
 * @deprecated
 */
final class ConnectionControl
{
    /**
     * Whether the process serving the connection holds a granted advisory lock of the key's two halves.
     */
    private const string HELD_ADVISORY_LOCK = <<<'SQL'
        select exists (
            select 1 from pg_locks
            where locktype = 'advisory' and granted and pid = pg_backend_pid()
                and pid = ? and classid = ? and objid = ? and objsubid = 1
        )
        SQL;

    /**
     * Sets how long this connection waits for a lock, until it is reset.
     */
    public static function setLockTimeout(ConnectionInterface $connection, int $milliseconds): void
    {
        $connection->statement("SET lock_timeout = '{$milliseconds}ms'");
    }

    public static function resetLockTimeout(ConnectionInterface $connection): void
    {
        $connection->statement('RESET lock_timeout');
    }

    /**
     * Sets the open transaction's isolation level, and makes it read only when asked.
     */
    public static function setTransactionIsolation(
        ConnectionInterface $connection,
        string $level,
        bool $isReadOnly,
    ): void {
        $access = $isReadOnly ? ' READ ONLY' : '';
        $isolation = strtoupper($level);

        $connection->statement("SET TRANSACTION ISOLATION LEVEL {$isolation}{$access}");
    }

    /**
     * Sets the lock and statement timeouts for the open transaction only.
     */
    public static function setTransactionTimeouts(
        ConnectionInterface $connection,
        int $lockMilliseconds,
        int $statementMilliseconds,
    ): void {
        $connection->statement("SET LOCAL lock_timeout = '{$lockMilliseconds}ms'");
        $connection->statement("SET LOCAL statement_timeout = '{$statementMilliseconds}ms'");
    }

    /**
     * Waits for the session's advisory lock of the key.
     */
    public static function takeAdvisoryLock(ConnectionInterface $connection, int $key): void
    {
        $connection->statement('select pg_advisory_lock(?)', [$key]);
    }

    /**
     * Waits for the session's advisory lock of the name within its space.
     */
    public static function takeNamedAdvisoryLock(ConnectionInterface $connection, int $space, string $name): void
    {
        $connection->select('SELECT pg_advisory_lock(?, hashtext(?))', [$space, $name]);
    }

    public static function releaseAdvisoryLock(ConnectionInterface $connection, int $key): void
    {
        $connection->statement('select pg_advisory_unlock(?)', [$key]);
    }

    /**
     * The id of the database process that serves this connection.
     */
    public static function backendId(ConnectionInterface $connection): int
    {
        return (int) $connection->scalar('select pg_backend_pid()');
    }

    /**
     * Waits for the advisory lock of the name within its space, held until the open transaction ends.
     */
    public static function takeTransactionAdvisoryLock(ConnectionInterface $connection, int $space, string $name): void
    {
        $connection->select('SELECT pg_advisory_xact_lock(?, hashtext(?))', [$space, $name]);
    }

    /**
     * Gives back the session's advisory lock of the name, and answers whether it was held.
     */
    public static function releaseNamedAdvisoryLock(ConnectionInterface $connection, int $space, string $name): bool
    {
        $bindings = [
            $space,
            $name,
        ];

        $released = $connection->selectOne('SELECT pg_advisory_unlock(?, hashtext(?)) AS released', $bindings, false);

        return $released?->released === true;
    }

    /**
     * Whether the database process holds the advisory lock of the key, as the process that serves this connection.
     */
    public static function holdsAdvisoryLock(ConnectionInterface $connection, int $backendId, int $key): bool
    {
        $high = ($key >> 32) & 0xFFFFFFFF;
        $low = $key & 0xFFFFFFFF;

        return (bool) $connection->scalar(self::HELD_ADVISORY_LOCK, [$backendId, $high, $low]);
    }

    /**
     * The isolation of the open transaction, as the database names it.
     */
    public static function transactionIsolation(ConnectionInterface $connection): string
    {
        return (string) $connection->scalar('SHOW transaction_isolation');
    }

    /**
     * How long the connection waits for a lock, as the database writes it.
     */
    public static function lockTimeout(ConnectionInterface $connection): string
    {
        return (string) $connection->scalar("SELECT current_setting('lock_timeout')");
    }
}
