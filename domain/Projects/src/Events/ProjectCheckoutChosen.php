<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * An actor works in this project folder from its next turn on.
 */
final readonly class ProjectCheckoutChosen implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $checkoutId) {}
}
