<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Docking;

use App\Actors\Contracts\Actor;
use Domain\Chat\Contracts\Docking\CardContext as CardContextContract;
use Domain\Chat\Contracts\Docking\DestinationGate;
use Domain\Chat\Support\Cards\DockDestination;
use Domain\Chat\Support\Docking\CardContext;

/**
 * A gate that knows every page, for tests that are not about pages.
 */
final readonly class OpenGate implements DestinationGate
{
    public function isDeclared(DockDestination $destination): bool
    {
        return true;
    }

    public function context(): CardContextContract
    {
        return new CardContext($this);
    }
}
