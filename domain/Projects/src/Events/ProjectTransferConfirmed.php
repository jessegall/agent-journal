<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

/**
 * The owner chose the files of a transfer and they are being sent.
 */
final readonly class ProjectTransferConfirmed implements ProjectEvent
{
    public function __construct(public string $projectId, public int $number, public string $transferId) {}
}
