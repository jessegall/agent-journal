<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\IdList;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxMemberResource;
use App\Inboxes\Resources\InboxResource;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Reads the restarts a chat docks through the chat's agents, under their own record type, so the chat mark reads the
 * same card.
 *
 * @deprecated
 */
final readonly class RestartDockableProvider implements DockableProvider
{
    public function requireReadable(DockDefinition $definition, InboxResource $inbox, string $id): Dockable
    {
        $agentIds = [];

        foreach ($inbox->activeMembers as $member) {
            $actor = $this->actorOf($member);

            if (ActorAbility::WorksInSessions->isHeldBy($actor)) {
                $agentIds[] = $actor->id;
            }
        }

        return new DockedRestart($this->restartOf($definition, $id, $agentIds));
    }

    public function cardsFor(
        DockDefinition $definition,
        Inbox $inbox,
        CardContext $context,
        array|string ...$ids,
    ): array {
        $flatIds = IdList::flatten($ids);

        $cards = [];

        foreach ($this->restartsAmong($inbox, $flatIds) as $restart) {
            $docked = new DockedRestart($restart);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    /**
     * @param  string|list<string>  ...$agentIds
     */
    private function restartOf(DockDefinition $definition, string $id, array|string ...$agentIds): AgentRestart
    {
        $unavailable = DockSourceUnavailable::of($definition->type, $id);
        $found = Option::fromValue($this->restartsOf(...$agentIds)->firstWhere('id', $id));

        return $found->getOrThrow($unavailable);
    }

    /**
     * The restarts among these ids that belong to an agent of the inbox.
     *
     * @param  string|list<string>  ...$ids
     * @return list<AgentRestart>
     */
    private function restartsAmong(Inbox $inbox, array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $agents = $inbox->activeActorsOfType(Agent::class);
        $agentIds = array_map(static fn (ActorReference $agent) => $agent->id, $agents);
        $restarts = $this->restartsOf($agentIds)->whereIn('id', $flatIds);

        return array_values($restarts->all());
    }

    /**
     * Every restart of these agents, the members of the inbox.
     *
     * @param  string|list<string>  ...$agentIds
     * @return Collection<int, AgentRestart>
     */
    private function restartsOf(array|string ...$agentIds): Collection
    {
        $flatAgentIds = IdList::flatten($agentIds);

        $agents = AgentResolver::collection($flatAgentIds)->resolve();

        return $agents->flatMap(static fn (Agent $agent) => $agent->restarts);
    }

    private function actorOf(InboxMemberResource $member): ActorReference
    {
        $text = "{$member->actorType}:{$member->actorId}";

        return ActorReference::fromText($text);
    }
}
