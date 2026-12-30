<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\EndPluginCheck\EndPluginCheckCommand;
use Domain\Plugins\Commands\FailPluginCheck\FailPluginCheckCommand;
use Domain\Plugins\Commands\FillProjectFolders\FillProjectFoldersCommand;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Runs a check that a worker holds: takes the snapshot, has the plugin read it and ends the run with its one outcome.
 */
final readonly class CheckRunner
{
    /**
     * The seconds a worker holds a run before another may take it over, counted again from each batch it checked.
     */
    public const int CLAIM_SECONDS = 900;

    public function __construct(
        private RunSnapshotter $snapshotter,
        private ReleaseChecker $checker,
        private CommandBus $commands,
    ) {}

    /**
     * Runs the check of the plugin under the claim and gives the snapshot it read, also when the run did not take one.
     */
    public function run(string $pluginId, string $runId, string $claim): CheckoutSnapshot
    {
        $run = PluginCheckRun::queryUnder(Plugin::query()->whereKey($pluginId))->findOrFail($runId);
        $snapshot = $this->snapshotter->snapshotFor($run);

        if (! $snapshot->isCaptured()) {
            $this->failWith($run, $claim, $snapshot->result->value);

            return $snapshot;
        }

        $this->keepFiles($run, $snapshot);

        if ($run->reach->is(RunReach::Folders)) {
            $this->findFolders($run, $claim, $snapshot);
        } else {
            $this->check($run, $claim, $snapshot);
        }

        return $snapshot;
    }

    /**
     * Has the plugin check the snapshot, and ends the run with its report.
     */
    private function check(PluginCheckRun $run, string $claim, CheckoutSnapshot $snapshot): void
    {
        $advance = $run->advance($claim, ?, ?, self::CLAIM_SECONDS, ...);

        $this->endWith($run, $claim, $snapshot, $this->checker->reportOn($run, $snapshot, $advance));
    }

    /**
     * Fills in the folders the plugin finds in the snapshot, and ends the run; it fails when the plugin found none.
     */
    private function findFolders(PluginCheckRun $run, string $claim, CheckoutSnapshot $snapshot): void
    {
        $manifest = PluginManifest::of($run->release->manifest);
        $folders = $this->checker->foldersIn($manifest, $snapshot, $run->trigger);

        if ($folders->isEmpty()) {
            $this->failWith($run, $claim, PluginCheckRun::NO_FOLDERS);

            return;
        }

        $found = $folders->get();

        foreach ($run->findProjectPlugin() as $choice) {
            $this->commands->dispatch(
                new FillProjectFoldersCommand(
                    $choice->plugin_id,
                    $choice->id,
                    $found->checked,
                    $found->leftOut,
                    $run->trigger,
                ),
            );
        }

        $this->endWith($run, $claim, $snapshot, CheckReport::withoutChanges());
    }

    /**
     * Ends the run the claim holds with the report.
     */
    private function endWith(
        PluginCheckRun $run,
        string $claim,
        CheckoutSnapshot $snapshot,
        CheckReport $report,
    ): void {
        $this->commands->dispatch(new EndPluginCheckCommand($run->plugin_id, $run->id, $claim, $snapshot, $report));
    }

    /**
     * Ends the run the claim holds as failed for the reason.
     */
    private function failWith(PluginCheckRun $run, string $claim, string $reason): void
    {
        $this->commands->dispatch(new FailPluginCheckCommand($run->plugin_id, $run->id, $claim, $reason));
    }

    /**
     * Keeps the names of the files the plugin reads in the project, by which its folders are counted.
     */
    private function keepFiles(PluginCheckRun $run, CheckoutSnapshot $snapshot): void
    {
        $files = PluginManifest::of($run->release->manifest)->filesToRead();
        $paths = array_map(strval(...), array_keys($snapshot->files));
        $read = array_values(array_filter($paths, $files->holds(...)));

        foreach ($run->findProjectPlugin() as $choice) {
            $choice->keepFiles($read);
        }
    }
}
