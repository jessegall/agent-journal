<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A checkout of the project was linked to the inbox of the assignment it was made for.
 */
final readonly class ProjectCheckoutAssigned implements ProjectEvent
{
    public function __construct(
        public string $projectId,
        public int $number,
        public string $checkoutId,
    ) {}
}
