<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * A transfer of files between the linked machine and the journal was started.
 */
final readonly class ProjectTransferCreated implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $transferId) {}
}
