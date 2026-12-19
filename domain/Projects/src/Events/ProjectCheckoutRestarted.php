<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A checkout of the project that failed is being prepared again.
 */
final readonly class ProjectCheckoutRestarted implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $checkoutId) {}
}
