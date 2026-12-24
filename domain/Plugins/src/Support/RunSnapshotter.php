<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\PluginCheckRun;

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
    ) {}

    /**
     * The snapshot for the run.
     */
    public function snapshotFor(PluginCheckRun $run): CheckoutSnapshot
    {
        if ($run->checkout_id->isEmpty()) {
            return $this->linkedFolders->snapshotFor($run->id);
        }

        $settingsFile = PluginManifest::of($run->release->manifest)->settingsFile();

        return $this->checkouts->snapshotOf($run->project_id, $run->checkout_id->get(), $this->ranges->rangeOf($run->project_id, $run->reach, $run->lastWholeHead()), $settingsFile);
    }
}
