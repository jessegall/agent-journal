<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A transfer of files moved on, such as its preview being ready.
 */
final readonly class ProjectTransferUpdated implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $transferId) {}
}
