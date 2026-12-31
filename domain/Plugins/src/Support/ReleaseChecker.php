<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Dto\ScanStep;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Checks a snapshot in the image the release of a run brings, within the paths its project set for the plugin.
 */
final readonly class ReleaseChecker
{
    public function __construct(private CheckImageRunner $images) {}

    /**
     * The report of the run's check on the snapshot, incomplete when its release brings no image to scan with. The
     * closure is given how many files were checked so far and how many there are, and says whether the check goes on.
     *
     * @param  PluginCheckRun  $run
     * @param  CheckoutSnapshot  $snapshot
     * @param  Closure(int, int, Option<ScanStep>=): bool  $advance
     * @return CheckReport
     */
    public function reportOn(PluginCheckRun $run, CheckoutSnapshot $snapshot, Closure $advance): CheckReport
    {
        $manifest = PluginManifest::of($run->release->manifest);
        $files = $this->choiceOf($run)->withinFolders($manifest->filesToCheck($run->check_key));

        if ($snapshot->reach->is(RunReach::Changes) && $snapshot->filesToCheck($files) === []) {
            return CheckReport::withoutChanges();
        }

        $data = PluginDataVolume::of($run->project_id, $run->root->key);

        foreach ($manifest->checkImage() as $checkImage) {
            $report = $this->images->reportOn($run->project_id, $data, $checkImage, $snapshot, $files, $advance);

            return $report->on($snapshot, $files);
        }

        return CheckReport::incomplete(PluginCheckRun::NEEDS_UPDATE);
    }

    /**
     * The folders the plugin found in the snapshot; none when it cannot look for them or found nothing.
     *
     * @param  PluginManifest  $manifest
     * @param  CheckoutSnapshot  $snapshot
     * @param  CheckTrigger  $trigger  what started the search
     * @return Option<ProjectFolders>
     */
    public function foldersIn(PluginManifest $manifest, CheckoutSnapshot $snapshot, CheckTrigger $trigger): Option
    {
        $search = $manifest->folderSearchFor($trigger);

        foreach ($manifest->checkImage() as $checkImage) {
            return $search->map($checkImage->withCommand(...))->flatMap($this->images->findFolders(?, $snapshot));
        }

        return new None();
    }

    /**
     * How the project of the run set the plugin, which is as it was when the run started: a change of it ends the run.
     */
    private function choiceOf(PluginCheckRun $run): ProjectPlugin
    {
        return $run->root->projectPlugins()->forProject($run->project_id)->firstOrFail();
    }
}
