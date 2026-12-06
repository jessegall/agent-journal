<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Agents\Models\Agent;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Resolvers\ActivityMarkResolver;
use Domain\Chat\Support\Cards\ComposedCard;
use Domain\Chat\Support\Marks\MarkContent;

/**
 * Reads the activity marks an agent's chat shows; a mark belongs to its agent's project.
 */
final readonly class ActivityMarkDockableProvider implements DockableProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentResolver $agent,

        #[Resolver]
        private ActivityMarkResolver $mark,

        // ----------[ Dependencies ]----------

        private MarkContent $contents,

    ) {}

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        return new DockedActivityMark($this->markOf($definition, $id), $this->contents);
    }

    public function ownerOf(DockDefinition $definition, string $id): ProjectOwner
    {
        $mark = $this->markOf($definition, $id);

        $agent = $this->agent->one($mark->actor_id)->resolve();

        return $agent->projectOwner();
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach ($this->mark->collection(...$ids)->resolve() as $mark) {
            $docked = new DockedActivityMark($mark, $this->contents);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    private function markOf(DockDefinition $definition, string $id): ActivityMark
    {
        $unavailable = DockSourceUnavailable::of($definition->type, $id);

        return $this->mark->ofId($id)->refusing($unavailable)->one()->resolve();
    }
}
