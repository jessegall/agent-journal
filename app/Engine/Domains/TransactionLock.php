<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\ConnectionInterface;

/**
 * A lock by name that one transaction holds until it commits or rolls back, so two commands that take it run one after
 * the other.
 */
final readonly class TransactionLock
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
     * Waits until no other transaction holds the lock, and holds it until this transaction ends.
     */
    public function acquire(): void
    {
        $this->database->select('select pg_advisory_xact_lock(hashtextextended(?, 0))', [$this->name]);
    }

    /**
     * Takes the lock until this transaction ends when no other holds it, and says whether it did; never waits.
     */
    public function tryAcquire(): bool
    {
        $result = $this->database->selectOne('select pg_try_advisory_xact_lock(hashtextextended(?, 0)) as granted', [
            $this->name,
        ]);

        return (bool) $result->granted;
    }
}
