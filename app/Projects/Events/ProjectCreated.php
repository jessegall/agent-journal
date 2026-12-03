<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Bus\Results\DefersUntilCommit;
use DateTimeImmutable;

/**
 * A project was connected from another machine and recorded under its key. Raised after the transaction committed.
 */
final readonly class ProjectCreated implements ConnectionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
