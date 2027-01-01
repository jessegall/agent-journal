<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use Domain\Core\Agents\Contracts\OutsideTurnEndedEvent;
use Override;

/**
 * A turn on words from outside is over, after which what rested during it is owed again.
 */
final readonly class OutsideTurnEnded implements OutsideTurnEndedEvent
{
    public function __construct(public string $actorId, public bool $isWalked = false) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function walked(): static
    {
        return new self($this->actorId, isWalked: true);
    }
}
