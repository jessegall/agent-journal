<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Concerns\ChangesProjectList;
use App\Projects\Contracts\ProjectFolderEvent;
use DateTimeImmutable;

/**
 * The preparation of a project's exported folder failed, with the diagnostic kept on the folder: no agent may work in
 * it until it is tried again.
 *
 * @deprecated
 */
final readonly class ProjectFolderFailed implements ClientUpdate, ConnectionEvent, ListSubjectFact, ProjectFolderEvent
{
    use ChangesProjectList;

    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
