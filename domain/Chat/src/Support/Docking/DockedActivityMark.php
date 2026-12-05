<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Stack;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Marks\MarkContents;

/**
 * An agent's activity mark as its chat shows it: one line saying what it did, in its icon and tone, with a spinner while
 * its fact goes on, and the detail its dialog shows.
 */
final readonly class DockedActivityMark implements Dockable
{
    public function __construct(private ActivityMark $mark, private MarkContents $contents) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->mark->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $shown = $this->mark->shown;
        $state = new StateLabel('state', $shown->status, $shown->tone, $shown->state);
        $header = new DockHeader($shown->line, $shown->icon, $state, [], $shown->width, $shown->value);

        $pieces = $this->contents->elementsOf($shown);
        $inspected = $this->contents->destinationOf($shown);

        return DockCard::named($header, Stack::root(...$pieces), $inspected);
    }
}
