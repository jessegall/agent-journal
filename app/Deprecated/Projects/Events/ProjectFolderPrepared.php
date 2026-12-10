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
