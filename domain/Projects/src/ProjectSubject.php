<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Records\RecordReference;
use Domain\Projects\Models\Project;
use PhpOption\Option;

/**
 * The subject of a run that works in a project: the project's reference as text. Nothing else writes or reads that
 * text.
 */
final class ProjectSubject
{
    /**
     * The subject of a run in the project.
     */
    public static function of(string $projectId): string
    {
        return RecordReference::to(Project::class, $projectId)->toText();
    }

    /**
     * The project a run's subject names; none for a run about something else.
     *
     * @param  string  $subject
     * @return Option<string>
     */
    public static function projectIdOf(string $subject): Option
    {
        return RecordReference::findInText($subject)
            ->filter(static fn (RecordReference $reference): bool => $reference->isOf(Project::class))
            ->map(static fn (RecordReference $reference): string => $reference->id);
    }
}
