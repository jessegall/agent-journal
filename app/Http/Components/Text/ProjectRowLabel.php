<?php

declare(strict_types=1);

namespace App\Http\Components\Text;

use App\Http\Components\Component\Component;
use App\Http\Components\Field\ProjectField;
use App\Http\Components\Layout\Contracts\ProjectRowLabel as ProjectRowLabelContract;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Enums\ProjectSelectionType;
use App\Values\ProjectOwner;

/**
 * The badge a list row names its project by: under All projects the project's label, with its key beside a label
 * two projects share; a Global row says Global under every choice; a row of the one project chosen says nothing.
 */
final class ProjectRowLabel implements ProjectRowLabelContract
{
    private const string KEY = 'project';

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

    /**
     * @return list<Component>
     */
    public function partsFor(ProjectOwner $owner): array
    {
        $label = $this->labelFor($owner);

        return $label === null ? [] : [LayoutText::build()->asBadge()->key(self::KEY)->text($label)->finish()];
    }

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
            $this->labels[$project->id] = ProjectField::labelOf($project, $listed);
        }

        return $this->labels;
    }
}
