<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * Sending the chosen files of a transfer failed; the project keeps the files it used.
 */
final readonly class ProjectTransferFailed implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $transferId) {}
}
