<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * An actor was given a checkout of the project, which is being prepared.
 */
final readonly class ProjectCheckoutCreated implements ProjectEvent
{
    public function __construct(
        public string $projectId,
        public int $number,
        public string $checkoutId,
        public string $actorId,
    ) {}
}
