<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Checks a snapshot in the image the release of a run brings, or with the checker it names among those the journal has,
 * within the paths its project set for the plugin.
 */
final readonly class ReleaseChecker
{
    public function __construct(private Journal $journal, private CheckImageRunner $images) {}

    /**
     * The report of the run's check on the snapshot, incomplete when its release names no checker the journal has. The
     * closure is given how many files were checked so far and how many there are, and says whether the check goes on.
     *
     * @param  PluginCheckRun  $run
     * @param  CheckoutSnapshot  $snapshot
     * @param  Closure(int, int): bool  $advance
     * @return CheckReport
     */
    public function reportOn(PluginCheckRun $run, CheckoutSnapshot $snapshot, Closure $advance): CheckReport
    {
        $manifest = PluginManifest::of($run->release->manifest);
        $files = $this->choiceOf($run)->filesToCheck($manifest, $run->check_key);

        if ($snapshot->reach->is(RunReach::Changes) && $snapshot->filesToCheck($files) === []) {
            return CheckReport::withoutChanges();
        }

        foreach ($manifest->checker as $description) {
            $data = PluginDataVolume::of($run->project_id, $run->root->key);

            foreach ($description->checkImage as $checkImage) {
                $report = $this->images->reportOn($run->project_id, $data, $checkImage, $snapshot, $files, $advance);

                return $report->on($snapshot, $files);
            }

            foreach ($this->checkersOf($description) as $checker) {
                return $checker->reportOn($run->project_id, $data, $description, $snapshot, $files, $advance)
                    ->on($snapshot, $files);
            }
        }

        return CheckReport::incomplete('checker-unknown');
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

        foreach ($manifest->checker as $description) {
            foreach ($description->checkImage as $checkImage) {
                return $search->map($checkImage->withCommand(...))->flatMap($this->images->findFolders(?, $snapshot));
            }

            foreach ($this->checkersOf($description) as $checker) {
                return $search->flatMap($checker->findFolders(?, $snapshot));
            }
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

    /**
     * The checkers with the key the description names.
     *
     * @param  CheckerDescription  $description
     * @return array<array-key, PluginChecker>
     */
    private function checkersOf(CheckerDescription $description): array
    {
        $checkers = $this->journal->extensions()->implementing(PluginChecker::class)->make();

        return array_filter(
            $checkers,
            static fn (PluginChecker $checker): bool => $checker->key() === $description->key,
        );
    }
}
