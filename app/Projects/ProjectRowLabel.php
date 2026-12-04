<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\CurrentProject;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Contracts\ProjectRowLabel as ProjectRowLabelContract;
use App\Projects\Data\ProjectData;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Enums\ProjectSelectionType;

/**
 * The words a list row names its project by: under All projects the project's label, with its key beside a label two
 * projects share; a Global row says Global under every choice; a row of the one project chosen says nothing.
 */
final class ProjectRowLabel implements ProjectRowLabelContract
{
    private const string GLOBAL_LABEL = 'Global';

    /**
     * Each project's label by id, read once for all the rows of a page.
     *
     * @var array<string, string>|null
     */
    private array|null $labels = null;

    public function __construct(
        private readonly CurrentProject $projects,
        private readonly ProjectDirectory $directory,
    ) {}

    public function labelFor(ProjectOwner $owner): string|null
    {
        if ($owner->isGlobal()) {
            return self::GLOBAL_LABEL;
        }

        if ($this->projects->selection()->type !== ProjectSelectionType::All) {
            return null;
        }

        return $this->labels()[$owner->projectId()];
    }

    public function lineFor(ProjectOwner $owner, string $line): string
    {
        $parts = [
            $this->labelFor($owner),
            $line,
        ];

        $shown = array_filter($parts, fn (string|null $part) => $part !== null && $part !== '');

        return implode(' · ', $shown);
    }

    /**
     * @return array<string, string>
     */
    private function labels(): array
    {
        if ($this->labels !== null) {
            return $this->labels;
        }

        $listed = $this->directory->listed();
        $this->labels = [];

        foreach ($listed as $project) {
            $this->labels[$project->id] = self::labelOf($project, $listed);
        }

        return $this->labels;
    }

    /**
     * A project's label, with its key beside it when another listed project shares the label.
     *
     * @param  list<ProjectData>  $listed
     */
    private static function labelOf(ProjectData $project, array $listed): string
    {
        foreach ($listed as $other) {
            if ($other->id !== $project->id && $other->label === $project->label) {
                return "{$project->label} · {$project->key}";
            }
        }

        return $project->label;
    }
}
