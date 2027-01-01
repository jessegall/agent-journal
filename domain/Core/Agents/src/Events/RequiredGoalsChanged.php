<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\States\Contracts\OneStackEvent;
use Override;

/**
 * Something happened that may have changed what an agent has to do first.
 */
final readonly class RequiredGoalsChanged implements OneStackEvent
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
