<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Concerns\ChangesProjectList;
use App\Projects\Contracts\ProjectFolderEvent;
use DateTimeImmutable;

/**
 * A project's exported folder was prepared and verified, so agents may work in it.
 *
 * @deprecated
 */
final readonly class ProjectFolderPrepared implements ClientUpdate, ConnectionEvent, ListSubjectFact, ProjectFolderEvent
{
    use ChangesProjectList;

    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
