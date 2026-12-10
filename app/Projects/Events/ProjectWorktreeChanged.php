<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Concerns\ChangesProjectList;
use App\Projects\Enums\ProjectWorktreeStatus;
use DateTimeImmutable;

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
