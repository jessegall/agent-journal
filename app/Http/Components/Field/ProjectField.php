<?php

declare(strict_types=1);

namespace App\Http\Components\Field;

use App\Http\Components\Component\Component;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Layout\Contracts\ProjectField as ProjectFieldContract;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Contracts\ProjectDestination;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Enums\ProjectSelectionType;

/**
 * The Project field of a create dialog: under All projects a choice of every project, by label with the key beside a
 * label two projects share; within one project no field, since the record goes to that project.
 */
final readonly class ProjectField implements ProjectFieldContract
{
    /**
     * The name the chosen project is sent under.
     */
    public const string NAME = 'project';

    private const string LABEL = 'Project';

    private const string GLOBAL_LABEL = 'Global';

    public function __construct(
        private CurrentProject $projects,
        private ProjectDirectory $directory,
    ) {}

    /**
     * The field of a dialog whose record belongs to one project; none within a selection of one.
     *
     * @return list<Component>
     */
    public function forProject(): array
    {
        return $this->fieldsWith([], []);
    }

    /**
     * The field of a dialog whose record may also be Global, which is offered after the projects.
     *
     * @return list<Component>
     */
    public function forProjectOrGlobal(): array
    {
        return $this->fieldsWith([ProjectDestination::GLOBAL], [self::GLOBAL_LABEL]);
    }

    /**
     * The field offering every project and then the extra options, under All projects only.
     *
     * @param  list<string>  $extraOptions
     * @param  list<string>  $labels
     * @return list<Component>
     */
    private function fieldsWith(array $extraOptions, array $labels): array
    {
        if ($this->projects->selection()->type !== ProjectSelectionType::All) {
            return [];
        }

        $listed = $this->directory->listed();

        $options = [
            ...array_map(fn (ProjectData $project) => $project->id, $listed),
            ...$extraOptions,
        ];

        return [LayoutField::build()
            ->key(self::NAME)
            ->label(self::LABEL)
            ->field(
                LayoutFieldData::build()
                    ->name(self::NAME)
                    ->options($options)
                    ->optionLabels([...$this->labelsOf($listed), ...$labels])
                    ->finish(),
            )
            ->style(FieldStyle::Choice)
            ->finish()];
    }

    /**
     * The project's label as a choice and a row show it, with its key beside a label another listed project shares.
     *
     * @param  list<ProjectData>  $listed
     */
    public static function labelOf(ProjectData $project, array $listed): string
    {
        foreach ($listed as $other) {
            if ($other->id !== $project->id && $other->label === $project->label) {
                return "{$project->label} · {$project->key}";
            }
        }

        return $project->label;
    }

    /**
     * Each project's label as labelOf writes it.
     *
     * @param  list<ProjectData>  $listed
     * @return list<string>
     */
    private function labelsOf(array $listed): array
    {
        return array_map(fn (ProjectData $project) => self::labelOf($project, $listed), $listed);
    }
}
