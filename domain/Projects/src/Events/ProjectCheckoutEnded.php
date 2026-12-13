<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A checkout of the project ended, as its actor got another one.
 */
final readonly class ProjectCheckoutEnded implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $checkoutId) {}
}
