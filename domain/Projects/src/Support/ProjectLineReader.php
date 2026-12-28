<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Overview\ShortList;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectFolderAgent;

/**
 * Says which project an agent works in, and which others it holds, with their folders.
 */
final readonly class ProjectLineReader
{
    public function __construct(
        private DriverRunStore $runs,
        private FolderAgentReader $folderAgents,
        private WorkingProjectReader $projects,
    ) {}

    /**
     * The line about the project on the user's machine the agent works in; none for an agent that works in none.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function machineLineFor(string $actorId): Option
    {
        return $this->folderAgents->findOfActor($actorId)
            ->map(static fn (ProjectFolderAgent $agent): string => __('projects.prompts.machine_project', [
                'name' => $agent->root->name,
            ]));
    }

    /**
     * A line for each project the agent holds, the one it works in first, and one more for each whose newest commits
     * may be missing. An agent on a user's own machine has the line of the one it works in.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function linesFor(string $actorId): array
    {
        $run = $this->runs->findFirst(DriverRunFilters::byActors($actorId)->open()->withMachineRun());

        if ($run->filterNot(self::worksInContainer(...))->isDefined()) {
            return $this->workedLinesFor($actorId);
        }

        $lines = [];

        foreach ($this->machineLineFor($actorId) as $line) {
            $lines[] = $line;
        }

        $held = ProjectCheckout::query()->activeOf($actorId);
        $shown = $held->clone()->with('project')->limit(ShortList::LIMIT)->get();

        foreach ($shown as $checkout) {
            $lines[] = self::lineOf($checkout, $lines === []);

            foreach (self::unreadRemotePromptOf($checkout) as $line) {
                $lines[] = $line;
            }
        }

        if ($lines === []) {
            return $this->workedLinesFor($actorId);
        }

        return [...$lines, ...ShortList::restOf($held, $shown->count(), 'projects.overview.left_out')];
    }

    /**
     * The line about the project of the folder the agent runs in; empty for one that works in none.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function workedLinesFor(string $actorId): array
    {
        $line = $this->projects->projectOf($actorId)
            ->flatMap(Project::findById(...))
            ->map(self::workedProjectPromptOf(...));

        return [...$line];
    }

    /**
     * The line about the project whose folder the agent was started in.
     */
    private static function workedProjectPromptOf(Project $project): string
    {
        return __('projects.prompts.worked_project', [
            'id' => $project->id,
            'name' => $project->name,
        ]);
    }

    /**
     * The line about newest commits that may be missing; none for a checkout whose repository was read.
     *
     * @param  ProjectCheckout  $checkout
     * @return Option<string>
     */
    private static function unreadRemotePromptOf(ProjectCheckout $checkout): Option
    {
        if (! $checkout->is_remote_unread) {
            return new None();
        }

        return new Some(__('projects.prompts.remote_unread', ['name' => $checkout->project->name]));
    }

    /**
     * The line about the project folder: the one the agent works in, or one beside it.
     */
    private static function lineOf(ProjectCheckout $checkout, bool $isCurrent): string
    {
        $project = $checkout->project;

        if ($isCurrent) {
            return __('projects.prompts.current_project', [
                'name' => $project->name,
                'folder' => ProjectFolderSource::FOLDER,
            ]);
        }

        return __('projects.prompts.other_project', [
            'name' => $project->name,
            'folder' => $project->folderBeside(),
        ]);
    }

    /**
     * Whether the run's agent works in a container of the journal.
     */
    private static function worksInContainer(DriverRunContract $run): bool
    {
        return $run->worksInAgentContainer();
    }
}
