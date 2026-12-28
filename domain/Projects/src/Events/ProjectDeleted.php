<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Projects\Models\Project;
use Override;

/**
 * A project was deleted.
 */
final readonly class ProjectDeleted implements ProjectRecordEvent, RecordDeletedEvent
{
    public function __construct(public string $projectId, public int $number) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Project::class, $this->projectId);
    }
}
