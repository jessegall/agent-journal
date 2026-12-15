<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectSubject;
use PhpOption\Option;

/**
 * Where a run in a project works: the subject that names the project, and the project's folder once it has one.
 */
final class ProjectRunLocation extends JournalDto
{
    /**
     * @param  string  $subject
     * @param  Option<string>  $workingFolder
     */
    public function __construct(
        public readonly string $subject,
        public readonly Option $workingFolder,
    ) {}

    /**
     * Where a run in the project works.
     */
    public static function fromProject(Project $project): self
    {
        $subject = ProjectSubject::of($project->id);

        return new self($subject, $project->folderLocation());
    }
}
