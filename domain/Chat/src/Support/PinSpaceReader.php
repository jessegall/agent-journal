<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Dto\PinDestination;
use Domain\Chat\Dto\PinSpace;
use Domain\Chat\Models\ChatPin;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Reads what a pin needs before it goes at the top of a chat.
 */
final readonly class PinSpaceReader
{
    public function __construct(
        private PinDestinationReader $destinations,
        private AgentsApi $agents,
    ) {}

    /**
     * Whether the actor can pin what the text names in the chat, beside what agents pinned there.
     */
    public function spaceFor(Actor $actor, InboxContract $inbox, string $destination): PinSpace
    {
        $pins = ChatPin::query()->inInbox($inbox->id)->lastPinnedFirst()->get();
        $pinnedBy = $pins->map(static fn (ChatPin $pin): string => $pin->actor_id)->values()->all();
        $agentIds = $this->agentIdsAmong([$actor->actorId(), ...$pinnedBy]);

        $agentPins = $pins->filter(
            static fn (ChatPin $pin): bool => in_array($pin->actor_id, $agentIds, true)
                && $pin->destination !== $destination,
        );

        $opened = $agentPins->map(static fn (ChatPin $pin): PinDestination => $pin->opened())->values()->all();
        $shown = $this->destinations->shownIn($inbox->id, [new PinDestination($destination), ...$opened]);
        $agentDestinations = array_keys(array_diff_key($shown, [$destination => true]));

        $ownPins = $agentPins->filter(static fn (ChatPin $pin): bool => $pin->actor_id === $actor->actorId());

        return new PinSpace(
            isDestinationShown: array_key_exists($destination, $shown),
            isPinnedByAgent: in_array($actor->actorId(), $agentIds, true),
            agentDestinations: $agentDestinations,
            ownDestinations: array_values(array_intersect($agentDestinations, $ownPins->pluck('destination')->all())),
        );
    }

    /**
     * The actors among these that are agents.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function agentIdsAmong(array $actorIds): array
    {
        return $this->agents->findMany(AgentFilters::forActors(array_values(array_unique($actorIds))))
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->values()
            ->all();
    }
}
