<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Plugins\Support\PluginReleaseDisk;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\SnapshotVolume;

/**
 * Removes release files and check files after the plugin's records are gone.
 */
final readonly class DeletePluginFiles implements Job
{
    /**
     * @param  list<string>  $digests
     * @param  list<string>  $runIds
     * @param  list<string>  $snapshots
     */
    public function __construct(public array $digests, public array $runIds, public array $snapshots) {}

    /**
     * Removes the installed copies, received files and saved snapshots.
     */
    public function handle(PluginReleaseDisk $releases, ReceivedFileDisk $received, SnapshotVolume $volume): void
    {
        foreach ($this->digests as $digest) {
            $releases->deleteIfUnused($digest);
        }

        foreach ($this->runIds as $runId) {
            $received->forget($runId);
        }

        if ($this->snapshots !== []) {
            $volume->remove($this->snapshots);
        }
    }
}
