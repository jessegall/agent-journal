<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Dto\CheckRange;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Reads from which commit the changes of a check run count: where its branch left the branch of its project, or the last
 * check of the whole project.
 */
final readonly class CheckRangeReader
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * What the run reads of its folder.
     */
    public function rangeOf(PluginCheckRun $run): CheckRange
    {
        $branch = $this->projects
            ->findFirst(ProjectFilters::all()->only($run->project_id))
            ->flatMap(static fn (ProjectContract $project): Option => $project->branch);

        return new CheckRange($run->reach, $branch, $run->lastWholeHead());
    }
}
