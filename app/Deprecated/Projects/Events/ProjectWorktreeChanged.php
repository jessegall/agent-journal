<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Projects\Concerns\ChangesProjectList;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use DateTimeImmutable;
use App\Deprecated\Projects\Events\ConnectionEvent;

/**
 * An agent's Git worktree of a project changed its status: it began to be made, became ready, failed, began to be
 * removed or was removed.
 *
 * @deprecated
 */
final readonly class ProjectWorktreeChanged implements ClientUpdate, ConnectionEvent, ListSubjectFact
{
    use ChangesProjectList;

    public function __construct(
        public string $projectId,
        public string $worktreeId,
        public ProjectWorktreeStatus $status,
        public DateTimeImmutable $occurredAt,
    ) {}
}
