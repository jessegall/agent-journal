<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Domain\Plugins\Dto\PlannedCheck;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Support\Str;

/**
 * Maps the files an agent's run changed to the checks they make due: those of each plugin on for the project and the
 * checkout the agent works in now, set to check after edits, that read a changed path. It only reads records: nothing
 * is copied or run here.
 */
final readonly class AdvisoryCheckPlanner
{
    public function __construct(private WorkingProjectReader $working, private DriverRunStore $runs) {}

    /**
     * The checks the run's changes make due; none while the agent works in no project or checkout.
     *
     * @return list<PlannedCheck>
     */
    public function checksFor(FileChangesRecorded $event): array
    {
        $planned = [];

        foreach ($this->working->projectOf($event->actorId) as $projectId) {
            foreach ($this->working->checkoutOf($event->actorId) as $checkoutId) {
                $changes = $this->changesOf($event);
                $planned = [...$planned, ...$this->dueIn($projectId, $checkoutId, $changes)];
            }
        }

        return $planned;
    }

    /**
     * The changes the run recorded.
     *
     * @return list<DriverRunFileChangeResource>
     */
    private function changesOf(FileChangesRecorded $event): array
    {
        $changes = [];

        foreach ($this->runs->fileChangesOf($event->subject) as $change) {
            if ($change->driverRunId === $event->runId) {
                $changes[] = $change;
            }
        }

        return $changes;
    }

    /**
     * The checks of every plugin on for the project in the checkout that read one of the changed paths; a checkout a
     * native subagent changed too is a shared one.
     *
     * @param  list<DriverRunFileChangeResource>  $changes
     * @return list<PlannedCheck>
     */
    private function dueIn(string $projectId, string $checkoutId, array $changes): array
    {
        $paths = array_values(array_unique(array_map(self::pathOf(...), $changes)));
        $isShared = array_filter($changes, self::isByNativeSubagent(...)) !== [];
        $scope = $isShared ? CheckoutScope::Shared : CheckoutScope::Own;

        $choices = ProjectPlugin::queryUnder(Plugin::query())
            ->where('project_id', $projectId)
            ->where('checkout_id', $checkoutId)
            ->where('state', ProjectPluginState::On)
            ->where('check_runs', CheckRuns::AfterEdits)
            ->with('release')
            ->get();

        $planned = [];

        foreach ($choices as $choice) {
            $planned = [...$planned, ...self::dueOf($choice, $paths, $scope)];
        }

        return $planned;
    }

    /**
     * The checks of the choice's release that read one of the paths; none for a release that is not usable.
     *
     * @param  list<string>  $paths
     * @return list<PlannedCheck>
     */
    private static function dueOf(ProjectPlugin $choice, array $paths, CheckoutScope $scope): array
    {
        if (! $choice->release->isUsable()) {
            return [];
        }

        $planned = [];

        foreach (PluginManifest::of($choice->release->manifest)->checks as $checkKey => $patterns) {
            if (self::isAnyEligible($choice, $patterns, $paths)) {
                $planned[] = new PlannedCheck(
                    $choice->plugin_id,
                    $choice->project_id,
                    $choice->checkout_id,
                    (string) $checkKey,
                    $choice->grant_revision,
                    $scope,
                );
            }
        }

        return $planned;
    }

    /**
     * Whether the check reads one of the paths in the choice's project.
     *
     * @param  list<string>  $patterns
     * @param  list<string>  $paths
     */
    private static function isAnyEligible(ProjectPlugin $choice, array $patterns, array $paths): bool
    {
        foreach ($paths as $path) {
            if ($choice->isEligible($patterns, $path)) {
                return true;
            }
        }

        return false;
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
