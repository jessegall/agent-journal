<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts\Docking;

use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * A durable source a conversation can dock: it names itself under its registered definition and is the one author
 * of its card.
 *
 * @deprecated
 */
interface Dockable
{
    /**
     * The identity a docked card of the record is kept under.
     */
    public function identifyFor(DockDefinition $definition): DockIdentity;

    /**
     * The card the record shows when docked, in the context.
     */
    public function composeDockCard(CardContext $context): DockCard;
}
