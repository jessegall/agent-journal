<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the folder of a frozen copy that is gone; one that stays is removed by the next sweep.
 */
final readonly class RemoveReleaseFolder implements BusMessage, ShouldQueue
{
    public function __construct(public string $releaseId) {}

    /**
     * Removes the folder.
     */
    public function handle(ReleaseDisk $disk): void
    {
        $disk->remove($this->releaseId);
    }
}
