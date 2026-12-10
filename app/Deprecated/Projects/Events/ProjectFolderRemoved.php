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
