<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Support\BundleFiles;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Removes the temporary server files once their assigned reader confirmed receipt.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class ForgetBundleFiles implements BusMessage, ShouldQueue
{
    public function __construct(public string $projectId, public string $bundleId) {}

    /**
     * Drops the files of the completed private transfer.
     */
    public function handle(BundleFiles $files): void
    {
        $files->forget($this->projectId, $this->bundleId);
    }
}
