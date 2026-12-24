<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\RunRange;
use Domain\Plugins\Enums\RunReach;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Reads from which commit the changes of a check run count: where its branch left the branch of its project, or the last
 * check of the whole project.
 */
final readonly class RunRangeReader
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * What a run in the project reads of its folder.
     *
     * @param  string  $projectId
     * @param  RunReach  $reach
     * @param  Option<string>  $lastWhole  the commit the last check of the whole project read
     * @return RunRange
     */
    public function rangeOf(string $projectId, RunReach $reach, Option $lastWhole = new None()): RunRange
    {
        $mainBranch = $this->projects
            ->findFirst(ProjectFilters::all()->only($projectId))
            ->flatMap(static fn (ProjectContract $project): Option => $project->branch);

        return new RunRange($reach, $mainBranch, $lastWhole);
    }
}
