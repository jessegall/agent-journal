<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Takes the copy a check run reads from the folder it checks: its checkout, or the files a machine sent from the linked
 * folder.
 */
final readonly class RunSnapshotter
{
    public function __construct(
        private CheckoutSnapshotter $checkouts,
        private LinkedFolderSnapshotter $linkedFolders,
        private RunRangeReader $ranges,
        private SnapshotVolume $volume,
    ) {}

    /**
     * The snapshot for the run, with the folders that are set for the project in the settings file of the checker. A search
     * for those folders gets the file as the project has it.
     */
    public function snapshotFor(PluginCheckRun $run): CheckoutSnapshot
    {
        $snapshot = $this->taken($run);

        if (! $snapshot->isCaptured() || $run->reach->is(RunReach::Folders)) {
            return $snapshot;
        }

        $settingsFile = PluginManifest::of($run->release->manifest)->settingsFile();

        $chosen = $run->findProjectPlugin()
            ->map(static fn (ProjectPlugin $choice): ProjectFolders => $choice->folders())
            ->filterNot(static fn (ProjectFolders $folders): bool => $folders->isEmpty());

        foreach ($chosen as $folders) {
            return $settingsFile->map($this->withFolders($snapshot, ?, $folders))->getOrElse($snapshot);
        }

        return $snapshot;
    }

    /**
     * The snapshot with the folders in its settings file; the same when they stand there already.
     */
    private function withFolders(CheckoutSnapshot $snapshot, string $file, ProjectFolders $folders): CheckoutSnapshot
    {
        $isWritten = $snapshot->config
            ->flatMap(ProjectFolders::fromPrinted(...))
            ->filter($folders->equals(...))
            ->isDefined();

        if ($isWritten) {
            return $snapshot;
        }

        $settings = $folders->writtenIn($snapshot->config->getOrElse('{}'));

        if (! $this->volume->write($snapshot->folder, $file, $settings)) {
            return CheckoutSnapshot::unavailable($snapshot->folder);
        }

        return $snapshot->withConfig($settings);
    }

    /**
     * The snapshot as the project stands.
     */
    private function taken(PluginCheckRun $run): CheckoutSnapshot
    {
        if ($run->checkout_id->isEmpty()) {
            return $this->linkedFolders->snapshotFor($run->id);
        }

        $settingsFile = PluginManifest::of($run->release->manifest)->settingsFile();

        $range = $this->ranges->rangeOf($run->project_id, $run->reach, $run->lastWholeHead());
        $checkoutId = $run->checkout_id->get();

        return $this->checkouts->snapshotOf($run->project_id, $checkoutId, $range, $settingsFile);
    }
}
