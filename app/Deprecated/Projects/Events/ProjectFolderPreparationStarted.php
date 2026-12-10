<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Projects\Concerns\ChangesProjectList;
use App\Deprecated\Projects\Contracts\ProjectFolderEvent;
use DateTimeImmutable;
use App\Deprecated\Projects\Events\ConnectionEvent;

/**
 * A project's exported folder began to be prepared again, after a failure, a removal or the owner's check: no agent is
 * granted it until the preparation answers.
 *
 * @deprecated
 */
final readonly class ProjectFolderPreparationStarted implements
    ClientUpdate,
    ConnectionEvent,
    ListSubjectFact,
    ProjectFolderEvent
{
    use ChangesProjectList;

    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
