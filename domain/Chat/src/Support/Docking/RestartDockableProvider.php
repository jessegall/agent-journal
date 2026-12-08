<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Agents\AgentResolver;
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
 */
final readonly class RestartDockableProvider implements DockableProvider
{
    public function requireReadable(DockDefinition $definition, Inbox $inbox, string $id): Dockable
    {
        return new DockedRestart($this->restartOf($definition, $inbox, $id));
    }

    public function cardsFor(DockDefinition $definition, Inbox $inbox, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach ($this->restartsAmong($inbox, $ids) as $restart) {
            $docked = new DockedRestart($restart);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    private function restartOf(DockDefinition $definition, Inbox $inbox, string $id): AgentRestart
    {
        $unavailable = DockSourceUnavailable::of($definition->type, $id);
        $found = Option::fromValue($this->restartsOf($inbox)->firstWhere('id', $id));

        return $found->getOrThrow($unavailable);
    }

    /**
     * The restarts among these ids that belong to an agent of the inbox.
     *
     * @param  list<string>  $ids
     * @return list<AgentRestart>
     */
    private function restartsAmong(Inbox $inbox, array $ids): array
    {
        $restarts = $this->restartsOf($inbox)->whereIn('id', $ids);

        return array_values($restarts->all());
    }

    /**
     * Every restart of the agents that are members of the inbox.
     *
     * @return Collection<int, AgentRestart>
     */
    private function restartsOf(Inbox $inbox): Collection
    {
        $agentIds = array_map(static fn (ActorReference $agent) => $agent->id, $inbox->activeActorsOfType(Agent::class));
        $agents = AgentResolver::collection(...$agentIds)->resolve();

        return $agents->flatMap(static fn (Agent $agent) => $agent->restarts);
    }
}
