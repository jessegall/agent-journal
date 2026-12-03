<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Contracts\ProjectFolderEvent;
use DateTimeImmutable;

/**
 * A project's exported folder began to be prepared again, after a failure, a removal or the owner's check: no agent is
 * granted it until the preparation answers.
 */
final readonly class ProjectFolderPreparationStarted implements ClientUpdate, ConnectionEvent, ProjectFolderEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
