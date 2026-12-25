<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Domain\Plugins\Dto\PlannedCheck;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Maps the files an agent's run changed to the checks they make due: those of each plugin on for the folder the agent
 * works in now, set to check after edits, that read a changed path. It only reads records: nothing
 * is copied or run here.
 */
final readonly class AdvisoryCheckPlanner
{
    public function __construct(private WorkingFolderReader $workingFolders, private DriverRunStore $runs) {}

    /**
     * The checks the run's changes make due; none while the agent works in no folder of a project.
     *
     * @param  FileChangesRecorded  $event
     * @return list<PlannedCheck>
     */
    public function checksFor(FileChangesRecorded $event): array
    {
        $planned = [];

        foreach ($this->workingFolders->workingFolderOf($event->actorId) as $workingFolder) {
            $choices = self::choicesIn($workingFolder);

            if ($choices->isNotEmpty()) {
                $changes = $this->runs->fileChangesOf(DriverRunFilters::all()->only($event->runId));

                $planned = [...$planned, ...self::dueAmong($choices, $changes)];
            }
        }

        return $planned;
    }

    /**
     * The plugins on for the project in the folder that check after edits.
     *
     * @param  WorkingFolder  $workingFolder
     * @return Collection<int, ProjectPlugin>
     */
    private static function choicesIn(WorkingFolder $workingFolder): Collection
    {
        return ProjectPlugin::queryUnder(Plugin::query())
            ->forWorkingFolder($workingFolder)
            ->where('state', ProjectPluginState::On)
            ->where('check_runs', CheckRuns::AfterEdits)
            ->with('release')
            ->get();
    }

    /**
     * The checks of the plugins that read one of the changed paths; a folder a native subagent changed too is a shared
     * one.
     *
     * @param  Collection<int, ProjectPlugin>  $choices
     * @param  list<DriverRunFileChangeResource>  $changes
     * @return list<PlannedCheck>
     */
    private static function dueAmong(Collection $choices, array $changes): array
    {
        $paths = array_values(array_unique(array_map(self::pathOf(...), $changes)));
        $isShared = array_filter($changes, self::isByNativeSubagent(...)) !== [];
        $scope = $isShared ? CheckoutScope::Shared : CheckoutScope::Own;

        $planned = [];

        foreach ($choices as $choice) {
            $planned = [...$planned, ...self::dueOf($choice, $paths, $scope)];
        }

        return $planned;
    }

    /**
     * The checks of the choice's release that read one of the paths; none for a release that is not usable.
     *
     * @param  ProjectPlugin  $choice
     * @param  list<string>  $paths
     * @param  CheckoutScope  $scope
     * @return list<PlannedCheck>
     */
    private static function dueOf(ProjectPlugin $choice, array $paths, CheckoutScope $scope): array
    {
        if (! $choice->release->isUsable()) {
            return [];
        }

        $manifest = PluginManifest::of($choice->release->manifest);
        $planned = [];

        foreach ($manifest->checkIds() as $checkKey) {
            if (array_any($paths, $choice->filesToCheck($manifest, $checkKey)->holds(...))) {
                $planned[] = new PlannedCheck(
                    $choice->plugin_id,
                    $choice->workingFolder(),
                    $checkKey,
                    $choice->grant_revision,
                    $scope,
                );
            }
        }

        return $planned;
    }

    /**
     * Whether a native subagent of the run made the change, in the checkout it shares with its agent.
     */
    private static function isByNativeSubagent(DriverRunFileChangeResource $change): bool
    {
        return $change->nativeSubagentKey->isDefined();
    }

    /**
     * The path a change left, without a leading ./ the watcher may write.
     */
    private static function pathOf(DriverRunFileChangeResource $change): string
    {
        return Str::chopStart($change->path, ['./', '/']);
    }
}
