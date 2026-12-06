<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;

/**
 * Reads the restarts an agent's chat docks under their own record type, so the chat mark reads the same card; a
 * restart belongs to its agent's project.
 */
final readonly class RestartDockableProvider implements DockableProvider
{
    public function __construct(
        #[Resolver]
        private AgentResolver $agentResolver,
        #[Resolver]
        private AgentRestartResolver $agentRestartResolver,
    ) {}

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        return new DockedRestart($this->restartOf($definition, $id));
    }

    public function ownerOf(DockDefinition $definition, string $id): ProjectOwner
    {
        $restart = $this->restartOf($definition, $id);
        $agent = $this->agentResolver->oneById($restart->agent_id)->resolve();

        return $agent->projectOwner();
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach ($this->agentRestartResolver->manyById(...$ids)->resolve() as $restart) {
            $docked = new DockedRestart($restart);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    private function restartOf(DockDefinition $definition, string $id): AgentRestart
    {
        $unavailable = DockSourceUnavailable::of($definition->type, $id);

        return $this->agentRestartResolver->ofId($id)->refusing($unavailable)->one()->resolve();
    }
}
