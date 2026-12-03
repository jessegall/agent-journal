<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Contracts\ProjectExportAttemptEvent;
use App\Projects\Enums\ProjectExportAttemptStatus;

/**
 * A request to add a folder by its script moved on: issued, reported by the script, confirmed or cancelled.
 */
final readonly class ProjectExportAttemptChanged implements ClientUpdate, ProjectExportAttemptEvent
{
    public function __construct(
        public string $attemptId,
        public ProjectExportAttemptStatus $status,
    ) {}
}
