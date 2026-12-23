<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Takes the copy a check run reads from the place it checks: its checkout, or the files a computer sent from the linked
 * folder.
 */
final readonly class CheckSnapshotter
{
    public function __construct(
        private CheckoutSnapshotter $checkouts,
        private LinkedFolderSnapshotter $linkedFolders,
    ) {}

    /**
     * The snapshot for the run.
     */
    public function snapshotFor(PluginCheckRun $run): CheckoutSnapshot
    {
        if ($run->checkout_id->isEmpty()) {
            return $this->linkedFolders->snapshotFor($run->id);
        }

        return $this->checkouts->snapshotOf($run->project_id, $run->checkout_id->get());
    }
}
