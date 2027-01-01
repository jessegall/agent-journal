<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Support\TransferFiles;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Deletes the files kept for each transfer that ended or went with its project. Those of a transfer that still waits or
 * moves its files stay.
 */
#[RunEvery(10)]
#[Queue('long'), Connection('long')]
final class EndedTransferCleanup implements BusMessage, ShouldQueue
{
    /**
     * Reads the kept files before the transfers, so the files of a transfer made meanwhile are not seen.
     */
    public function handle(TransferFiles $files): void
    {
        $keptIds = $files->stagedTransferIds();
        $goingOn = ProjectTransfer::queryUnder(Project::query())->whereKey($keptIds)->notEnded()->pluck('id');

        foreach (array_diff($keptIds, $goingOn->all()) as $transferId) {
            $files->discard($transferId);
        }
    }
}
