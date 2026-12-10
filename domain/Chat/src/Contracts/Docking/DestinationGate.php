<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts\Docking;

use Domain\Chat\Support\Cards\DockDestination;

/**
 * Says whether a viewer may open a declared page with these arguments, so a card offers only the pages it may.
 *
 * @deprecated
 */
interface DestinationGate
{
    /**
     * Whether the destination is a page some domain declared, so a card may open it.
     */
    public function isDeclared(DockDestination $destination): bool;

    /**
     * The context cards are composed in, offering the pages this gate knows.
     */
    public function context(): CardContext;
}
