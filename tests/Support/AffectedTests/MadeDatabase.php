<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use PDO;

/**
 * The test database as it stands: the migrations it says it was made from, and the table that every making replaces.
 */
final readonly class MadeDatabase
{
    /**
     * @param  string  $migrations  the mark of the migrations, blank without one
     * @param  int  $table  the number Postgres gave the table of migrations, 0 without one
     */
    public function __construct(public string $migrations, public int $table) {}

    /**
     * How the database of the connection stands now.
     */
    public static function on(PDO $connection): self
    {
        $row = $connection->query(
            "select coalesce(shobj_description(oid, 'pg_database'), ''), coalesce(to_regclass('migrations')::oid::bigint, 0) "
            .'from pg_database where datname = current_database()',
        )->fetch(PDO::FETCH_NUM);

        return new self((string) $row[0], (int) $row[1]);
    }

    /**
     * Whether it was made anew since then, although its migrations are the same.
     */
    public function isMadeAgainSince(self $before): bool
    {
        return $before->migrations !== ''
            && $before->migrations === $this->migrations
            && $before->table !== $this->table;
    }
}
