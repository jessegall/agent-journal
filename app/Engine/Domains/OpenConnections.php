<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * The connections to the database that are open now, each with a name no other connection ever gets. A process that
 * dies loses its connection at once, so the name says whether it still lives.
 */
final readonly class OpenConnections
{
    /**
     * The process of the database that serves a connection, with the moment it began: numbers of processes come back.
     */
    private const string NAME = "pid || '@' || extract(epoch from backend_start)";

    public function __construct(private ConnectionInterface $database) {}

    /**
     * The name of the connection this process uses.
     */
    public function currentName(): string
    {
        return $this->names()->whereRaw('pid = pg_backend_pid()')->value('name');
    }

    /**
     * The query for the names of all open connections. Those of another user of the database come without their moment.
     */
    public function names(): Builder
    {
        return $this->database->table('pg_stat_activity')
            ->whereNotNull('backend_start')
            ->selectRaw(self::NAME.' as name');
    }
}
