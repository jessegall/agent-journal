<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads the restarts an agent's chat docks under their own record type, so the chat mark reads the same card.
 */
final readonly class RestartDockableProvider implements DockableProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------


    ) {}

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        return new DockedRestart($this->restartOf($definition, $id));
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach ($this->restartsAmong($ids) as $restart) {
            $docked = new DockedRestart($restart);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    private function restartOf(DockDefinition $definition, string $id): AgentRestart
    {
        $unavailable = DockSourceUnavailable::of($definition->type, $id);

        $agent = AgentResolver::holdingRestart($id)->optional()->resolve()->getOrThrow($unavailable);

        return $agent->restart($id);
    }

    /**
     * The restarts among these ids, whichever agents hold them.
     *
     * @param  list<string>  $ids
     * @return list<AgentRestart>
     */
    private function restartsAmong(array $ids): array
    {
        $agents = AgentResolver::holdingRestarts($ids)->many()->resolve();
        $restarts = $agents->flatMap(static fn (Agent $agent) => $agent->restarts)->filter(static fn (AgentRestart $restart) => in_array($restart->id, $ids, true));

        return array_values($restarts->all());
    }
}
