<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Support\ReceivedWork;

/**
 * Reads what a turn that starts in an inbox counts for beside that inbox.
 */
final readonly class TurnWork
{
    public function __construct(private DriverRunStore $runs, private ReceivedWork $work) {}

    /**
     * What the writers of its messages worked for, and what the turn before counted for when it goes on with that one,
     * as every turn does that starts with no message.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  bool  $goesOn
     * @return list<string>
     */
    public function addedFor(string $actorId, string $inboxId, array $messageIds, bool $goesOn): array
    {
        if ($messageIds === []) {
            return $this->workBefore($actorId, $inboxId);
        }

        $received = $this->work->subjectsOf($inboxId, $messageIds);

        if (! $goesOn) {
            return $received;
        }

        return [...$this->workBefore($actorId, $inboxId), ...$received];
    }

    /**
     * What the turn before counted for beside the inbox.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return list<string>
     */
    private function workBefore(string $actorId, string $inboxId): array
    {
        $filters = DriverRunFilters::byActors($actorId)->forSubjects(InboxSubject::of($inboxId));

        return $this->runs->findFirst($filters)
            ->map(static fn (DriverRunContract $run): array => $run->addedSubjects)
            ->getOrElse([]);
    }
}
