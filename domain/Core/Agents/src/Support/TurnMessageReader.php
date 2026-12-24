<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Finds the messages the running turn of an agent is about.
 */
final readonly class TurnMessageReader
{
    public function __construct(
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * The messages the turn was started with, and those the agent read in the inbox of the turn since; none for an
     * agent that runs no turn of the journal.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function idsOf(string $actorId): array
    {
        $turn = $this->runs->openRunOfActor($actorId)->filter(
            static fn (DriverRun $run): bool => $run->type->is(DriverRunType::Turn),
        );

        foreach ($turn as $run) {
            foreach (InboxSubject::inboxIdOf($run->subject) as $inboxId) {
                return $this->idsSince($run, $inboxId);
            }
        }

        return [];
    }

    /**
     * What the agent was handed and what it read in the inbox since the run began.
     *
     * @param  DriverRun  $run
     * @param  string  $inboxId
     * @return list<string>
     */
    private function idsSince(DriverRun $run, string $inboxId): array
    {
        $handed = TurnDelivery::query()
            ->forActorId($run->actor_id)
            ->inInbox($inboxId)
            ->accepted()
            ->where('updated_at', '>=', $run->created_at)
            ->pluck('message_ids')
            ->all();

        $reader = $this->actors->actorOf($run->actor_id);
        $filters = MessageFilters::inInbox($inboxId)->readSince($run->created_at, $reader);

        return array_values(array_unique([
            ...array_merge(...$handed),
            ...$this->inboxes->messageHeaders($filters)->keys()->all(),
        ]));
    }
}
