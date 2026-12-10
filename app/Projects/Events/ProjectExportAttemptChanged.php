<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Concerns\ChangesProjectList;
use App\Projects\Enums\ProjectExportAttemptStatus;

/**
 * A request to add a folder by its script moved on: issued, reported by the script, confirmed or cancelled.
 */
final readonly class ProjectExportAttemptChanged implements ClientUpdate, ListSubjectFact, ProjectExportAttemptEvent
{
    use ChangesProjectList;

    public function __construct(
        public string $attemptId,
        public ProjectExportAttemptStatus $status,
    ) {}
}
