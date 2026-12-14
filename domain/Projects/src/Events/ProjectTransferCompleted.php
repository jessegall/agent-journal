<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * The chosen files of a transfer arrived and the project uses them.
 */
final readonly class ProjectTransferCompleted implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $transferId) {}
}
