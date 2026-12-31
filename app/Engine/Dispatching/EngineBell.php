<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Sleep;
use PDO;
use Pdo\Pgsql;

/**
 * Wakes the engine when work was committed. A ring that is lost costs one idle wait at most.
 */
final class EngineBell
{
    private const int NOTICE_LIMIT = 32;

    /**
     * How long one statement of the engine may take.
     */
    private const string STATEMENT_LIMIT_QUERY = "select set_config('statement_timeout', '5000', false)";

    /**
     * The session that listens; none before the first subscription.
     *
     * @var Option<PDO>
     */
    private Option $listening;

    public function __construct(private readonly EngineConnection $connection)
    {
        $this->listening = new None();
    }

    /**
     * Listens on the engine's session, and again after it was made anew.
     */
    public function subscribe(): void
    {
        $database = $this->connection->database();
        $session = $database->getPdo();

        if ($this->listening->isSameAs(new Some($session))) {
            return;
        }

        $database->unprepared('listen journal_ready');
        $database->unprepared(self::STATEMENT_LIMIT_QUERY);

        $this->listening = new Some($session);
    }

    /**
     * Stops listening and lets go of the session.
     */
    public function close(): void
    {
        if ($this->listening->isEmpty()) {
            return;
        }

        $this->connection->database()->unprepared('unlisten journal_ready');

        $this->listening = new None();
    }

    /**
     * Returns at the first ring, with the ones that came with it, or after the given time.
     *
     * @param  int  $milliseconds
     * @return bool whether it rang
     */
    public function waitForRing(int $milliseconds): bool
    {
        $this->subscribe();

        $session = $this->connection->database()->getPdo();

        if (! $session instanceof Pgsql) {
            Sleep::for($milliseconds)->milliseconds();

            return false;
        }

        $notice = $session->getNotify(PDO::FETCH_ASSOC, $milliseconds);
        $hasRung = $notice !== false;

        for ($count = 1; $notice !== false && $count < self::NOTICE_LIMIT; $count++) {
            $notice = $session->getNotify(PDO::FETCH_ASSOC, 0);
        }

        return $hasRung;
    }
}
