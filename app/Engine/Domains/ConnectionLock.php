<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\ConnectionInterface;

/**
 * A lock by name that one connection holds over all its transactions until it releases it. It is free again at once when
 * the process of that connection dies.
 */
final readonly class ConnectionLock
{
    private function __construct(private ConnectionInterface $database, private string $name) {}

    /**
     * The lock of the name on the connection.
     */
    public static function named(ConnectionInterface $database, string $name): self
    {
        return new self($database, $name);
    }

    /**
     * Takes the lock when no other connection holds it, and says whether it did; never waits.
     */
    public function tryAcquire(): bool
    {
        return $this->isGranted('select pg_try_advisory_lock(hashtextextended(?, 0)) as granted');
    }

    /**
     * Whether another connection holds the lock now, looked at in one go; it is not kept.
     */
    public function isTaken(): bool
    {
        $isFree = 'case when pg_try_advisory_lock(hashtextextended(?, 0)) then pg_advisory_unlock(hashtextextended(?, 0)) else false end';

        return ! $this->database->selectOne("select {$isFree} as is_free", [$this->name, $this->name])->is_free;
    }

    /**
     * Lets go of the lock.
     */
    public function release(): void
    {
        $this->isGranted('select pg_advisory_unlock(hashtextextended(?, 0)) as granted');
    }

    /**
     * Whether the database grants what the query requests of the lock.
     */
    private function isGranted(string $query): bool
    {
        $result = $this->database->selectOne($query, [$this->name]);

        return (bool) $result->granted;
    }
}
