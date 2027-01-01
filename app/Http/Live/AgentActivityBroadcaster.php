<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Health\Dto\ActivityShare;
use App\Engine\Health\Dto\AgentStarts;
use App\Engine\Health\Events\AgentActivityRecorded;
use App\Engine\Options\Some;
use App\Http\Health\AgentActivityPage;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends each viewer the rows of the tables of what agents do that changed: the Health table with what that viewer may
 * see, and the table of each machine to its owner.
 */
#[DisplayOnly]
final readonly class AgentActivityBroadcaster
{
    /**
     * How many rows one broadcast holds, so it stays small.
     */
    private const int ROWS_LIMIT = 40;

    /**
     * The name of the table of the Health section.
     */
    private const string HEALTH = 'health';

    public function __construct(
        private AgentActivityPage $rows,
        private JournalOwners $owners,
        private Dispatcher $events,
    ) {}

    /**
     * Sends what changed.
     */
    public function handle(AgentActivityRecorded $recorded): void
    {
        $journalOwners = $this->owners->ids();
        $tables = [];

        foreach ($recorded->shares as $share) {
            foreach ($share->ownerId->map(static fn (string $id): array => [$id])->getOrElse($journalOwners) as $viewer) {
                $tables[$viewer][self::HEALTH][] = $share;
            }

            foreach ($share->machineId as $machineId) {
                foreach ($share->ownerId as $ownerId) {
                    $tables[$ownerId][$machineId][] = $share;
                }
            }
        }

        foreach ($tables as $viewerId => $ofViewer) {
            foreach ($ofViewer as $subject => $shares) {
                $this->send((string) $viewerId, (string) $subject, $shares);
            }
        }
    }

    /**
     * Sends the viewer the rows of one table, a few at a time.
     *
     * @param  string  $viewerId
     * @param  string  $subject
     * @param  list<ActivityShare>  $shares
     */
    private function send(string $viewerId, string $subject, array $shares): void
    {
        $numbers = [];

        foreach ($shares as $share) {
            $numbers[$share->actorId][] = $share->starts;
        }

        $agents = [];

        foreach ($numbers as $actorId => $starts) {
            $agents[] = new AgentStarts((string) $actorId, new Some(array_sum($starts)));
        }

        foreach (array_chunk($this->rows->rowsOf($agents), self::ROWS_LIMIT) as $rows) {
            $this->events->dispatch(new AgentActivityShown([$viewerId], $subject, $rows));
        }
    }
}
