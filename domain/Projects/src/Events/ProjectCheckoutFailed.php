<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * The work that prepared a checkout of the project failed.
 */
final readonly class ProjectCheckoutFailed implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $checkoutId) {}
}
