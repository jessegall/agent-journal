<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\RecordCards\ModelRecordCard;
use Domain\Projects\Data\ProjectCardData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Override;

/**
 * The card of a project, read for all given projects at once.
 */
final readonly class ProjectCard extends ModelRecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Project::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return ProjectCardData::class;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            ProjectEvent::class,
        ];
    }
}
