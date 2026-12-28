<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\WorkerShare;
use Illuminate\Container\Attributes\DB;
use Illuminate\Database\PostgresConnection;
use PDO;
use Pdo\Pgsql;

/**
 * The signal of the database that a hook waits.
 */
final class HookEventSignal
{
    private const string LISTEN_QUERY = 'listen hook_events';

    /**
     * The longest time to sleep, in milliseconds.
     */
    private const int SLEEP_MILLISECONDS = 1000;

    /**
     * The connection that listens; none before the first wait.
     *
     * @var Option<PDO>
     */
    private Option $listening;

    public function __construct(
        #[DB]
        private readonly PostgresConnection $database,
    ) {
        $this->listening = new None();
    }

    /**
     * Sleeps until a hook of the share is reported, or for a second.
     */
    public function wait(WorkerShare $share): void
    {
        $connection = $this->listen();
        $endsAt = hrtime(true) + self::SLEEP_MILLISECONDS * 1_000_000;

        while ($connection instanceof Pgsql && ($left = intdiv($endsAt - hrtime(true), 1_000_000)) > 0) {
            $notice = $connection->getNotify(PDO::FETCH_ASSOC, $left);

            if ($notice === false || $share->has($notice['payload'])) {
                return;
            }
        }
    }

    /**
     * The connection once it listens, which it is told again only after it was made anew.
     */
    private function listen(): PDO
    {
        $connection = $this->database->getPdo();

        if (! $this->listening->isSameAs(new Some($connection))) {
            $this->database->unprepared(self::LISTEN_QUERY);

            $this->listening = new Some($connection);
        }

        return $connection;
    }
}
