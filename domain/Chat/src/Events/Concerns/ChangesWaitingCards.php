<?php

declare(strict_types=1);

namespace Domain\Chat\Events\Concerns;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Domain\Chat\Events\DockWaitEvent;
use Override;

/**
 * An event that a card was docked or closed, which changes how its chat stands only when the card waits for the viewer.
 *
 * @phpstan-require-implements ChoosesItsGroups
 */
trait ChangesWaitingCards
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInGroup(string $group): bool
    {
        return $group !== DockWaitEvent::class || $this->isWaiting;
    }
}
