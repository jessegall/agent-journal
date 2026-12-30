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
     * Has a connection commit without waiting for the disk: a hook that is lost with the machine is no loss.
     */
    private const string COMMIT_AT_ONCE_QUERY = "select set_config('synchronous_commit', 'off', false)";

    /**
     * The longest time to sleep, in milliseconds.
     */
    private const int SLEEP_MILLISECOND_LIMIT = 1000;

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
        $endsAt = hrtime(true) + self::SLEEP_MILLISECOND_LIMIT * 1_000_000;

        while ($connection instanceof Pgsql && ($left = intdiv($endsAt - hrtime(true), 1_000_000)) > 0) {
            $notice = $connection->getNotify(PDO::FETCH_ASSOC, $left);

            if ($notice === false || $share->has($notice['payload'])) {
                $this->forgetNotices($connection);

                return;
            }
        }
    }

    /**
     * Drops the notices that came with the one that woke the worker: their hooks are saved, so its next look finds them.
     */
    private function forgetNotices(Pgsql $connection): void
    {
        do {
            $notice = $connection->getNotify(PDO::FETCH_ASSOC, 0);
        } while ($notice !== false);
    }

    /**
     * The connection of a worker once it is set up, which happens again only after it was made anew.
     */
    private function listen(): PDO
    {
        $connection = $this->database->getPdo();

        if (! $this->listening->isSameAs(new Some($connection))) {
            $this->database->unprepared(self::LISTEN_QUERY);
            $this->database->unprepared(self::COMMIT_AT_ONCE_QUERY);

            $this->listening = new Some($connection);
        }

        return $connection;
    }
}
