<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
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
 * Reads the activity marks an agent's chat shows.
 */
final readonly class ActivityMarkDockableProvider implements DockableProvider
{
    public function __construct(

        // ----------[ Dependencies ]----------

        private MarkContent $contents,

    ) {}

    public function requireReadable(DockDefinition $definition, Inbox $inbox, string $id): Dockable
    {
        return new DockedActivityMark($this->markOf($definition, $id), $this->contents);
    }

    public function cardsFor(DockDefinition $definition, Inbox $inbox, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach (ActivityMarkResolver::collection(...$ids)->resolve() as $mark) {
            $docked = new DockedActivityMark($mark, $this->contents);
            $cards[] = new ComposedCard($docked->identifyFor($definition), $docked->composeDockCard($context));
        }

        return $cards;
    }

    private function markOf(DockDefinition $definition, string $id): ActivityMark
    {
        $unavailable = DockSourceUnavailable::of($definition->type, $id);

        return ActivityMarkResolver::option($id)->resolve()->getOrThrow($unavailable);
    }
}
