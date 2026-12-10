<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Concerns\ChangesProjectList;
use App\Projects\Contracts\ProjectFolderEvent;
use DateTimeImmutable;

/**
 * A project's exported folder was removed by the owner: no agent may work in it until it is reattached and verified.
 *
 * @deprecated
 */
final readonly class ProjectFolderRemoved implements ClientUpdate, ConnectionEvent, ListSubjectFact, ProjectFolderEvent
{
    use ChangesProjectList;

    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
