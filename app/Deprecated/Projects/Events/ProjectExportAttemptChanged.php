<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Projects\Concerns\ChangesProjectList;
use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Events\ProjectExportAttemptEvent;

/**
 * A request to add a folder by its script moved on: issued, reported by the script, confirmed or cancelled.
 *
 * @deprecated
 */
final readonly class ProjectExportAttemptChanged implements ListSubjectFact, LiveValueChanged, ProjectExportAttemptEvent
{
    use ChangesProjectList;

    public function __construct(
        public string $attemptId,
        public ProjectExportAttemptStatus $status,
    ) {}

    /**
     * The open pages that follow this request alone.
     */
    public function eventName(): string
    {
        return PageData::ExportAttempt->eventNameFor($this->attemptId);
    }

    /**
     * @return array<string, never>
     */
    public function deliveredProps(): array
    {
        return [];
    }
}
