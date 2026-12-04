<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Subtitle;

/**
 * An agent's activity mark as its chat shows it: one quiet line saying what it did.
 */
final readonly class DockedActivityMark implements Dockable
{
    public function __construct(private ActivityMark $mark) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->mark->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $line = $this->mark->line;

        return DockCard::ofParts($line, new Subtitle('line', $line));
    }
}
