<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Container\Attributes\DB;
use Illuminate\Database\PostgresConnection;
use PDO;
use Pdo\Pgsql;

/**
 * The signal of the database that a hook waits.
 */
final readonly class HookEventSignal
{
    private const string LISTEN_QUERY = 'listen hook_events';

    /**
     * The longest time to sleep, in milliseconds.
     */
    private const int SLEEP_MILLISECONDS = 1000;

    public function __construct(
        #[DB]
        private PostgresConnection $database,
    ) {}

    /**
     * Sleeps until a hook is reported, or for a second.
     */
    public function wait(): void
    {
        $this->database->unprepared(self::LISTEN_QUERY);

        $connection = $this->database->getPdo();

        if ($connection instanceof Pgsql) {
            $connection->getNotify(PDO::FETCH_ASSOC, self::SLEEP_MILLISECONDS);
        }
    }
}
