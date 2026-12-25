<?php

declare(strict_types=1);

namespace Domain\Integrations\Automation;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Ids;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Automation\AutomationDomain;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Agents\TurnDeliveryFilters;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Finds the messages the running turn of an agent is about.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class TurnMessageReader
{
    public function __construct(
        private DriverRunStore $runs,
        private AgentsApi $agents,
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
        $turn = $this->runs->findFirst(DriverRunFilters::byActors($actorId)->open())->filter(
            static fn (DriverRunContract $run): bool => $run->type->is(DriverRunType::Turn),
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
     * @param  DriverRunContract  $run
     * @param  string  $inboxId
     * @return list<string>
     */
    private function idsSince(DriverRunContract $run, string $inboxId): array
    {
        $takenFilters = TurnDeliveryFilters::takenSince($run->createdAt, $run->actorId, $inboxId);

        $handed = $this->agents->findTurnDeliveries($takenFilters)
            ->flatMap(static fn (TurnDeliveryResource $delivery): array => $delivery->messageIds)
            ->values()
            ->all();

        $reader = $this->actors->actorOf($run->actorId);
        $filters = MessageFilters::inInbox($inboxId)->readSince($run->createdAt, $reader);

        $read = $this->inboxes->findMessages($filters, new Ids());

        return array_values(array_unique([...$handed, ...$read]));
    }
}
