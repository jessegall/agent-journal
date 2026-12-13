<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Pages\Contracts\RecordCard;
use Domain\Projects\Data\ProjectCardData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Override;

/**
 * The card of a project, read for all given projects at once.
 */
final readonly class ProjectCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Project::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (Project::query()->findMany($recordIds) as $project) {
            $cards[$project->id] = ProjectCardData::from($project);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            ProjectEvent::class,
        ];
    }
}
