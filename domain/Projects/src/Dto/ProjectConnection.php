<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

/**
 * The connection of a project with a folder on a user's machine: the project's name, the folder, the state of the copy
 * the journal holds and the project's page. The project's reader and the terminal's Files tab both show it.
 */
final class ProjectConnection extends JournalDto
{
    /**
     * The line a user runs in the folder to open the journal there.
     */
    public const string OPEN_LINE = 'journal';

    /**
     * @param  string  $name
     * @param  string  $copyState
     * @param  string  $page
     * @param  Option<string>  $folder  the linked folder on the machine; none while the project has no linked folder
     */
    public function __construct(
        public readonly string $name,
        public readonly string $copyState,
        public readonly string $page,
        public readonly Option $folder = new None(),
    ) {}

    /**
     * The connection of a linked project.
     */
    public static function fromProject(Project $project): self
    {
        $copyState = self::copyStateOf($project);
        $page = route('projects.show', $project->id);

        return new self($project->name, $copyState, $page, $project->linkedFolder());
    }

    /**
     * The state of the newest volume that holds the project's files, or that there is no copy yet.
     */
    private static function copyStateOf(Project $project): string
    {
        $noCopy = __('projects.project_connection.no_copy');

        return $project->findNewestVolumeStorage()->map(self::labelOf(...))->getOrElse($noCopy);
    }

    /**
     * The words that describe the volume's state.
     */
    private static function labelOf(ProjectStorage $storage): string
    {
        return $storage->status->label();
    }
}
