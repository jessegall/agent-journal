<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Deprecated\Http\Navigation\Contracts\DeclaredPageCatalogue;
use Domain\Chat\Contracts\Docking\CardContext as CardContextContract;
use Domain\Chat\Contracts\Docking\DestinationGate as DestinationGateContract;
use Domain\Chat\Support\Cards\DockDestination;

/**
 * Lets a card open a page that some domain declared; the page checks the viewer's access again when it opens.
 *
 * @deprecated
 */
final readonly class DestinationGate implements DestinationGateContract
{
    public function __construct(private DeclaredPageCatalogue $pages) {}

    public function isDeclared(DockDestination $destination): bool
    {
        return $destination->isDeclaredIn($this->pages);
    }

    public function context(): CardContextContract
    {
        return new CardContext($this);
    }
}
