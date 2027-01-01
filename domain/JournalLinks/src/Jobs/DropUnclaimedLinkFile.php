<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\JournalLinks\Support\LinkFileDisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes a file of another journal whose message did not come within a day.
 */
#[Queue('long'), Connection('long')]
final class DropUnclaimedLinkFile implements BusMessage, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $linkId, public readonly string $fileId) {}

    /**
     * Removes the file, unless its message came or it was sent again since.
     */
    public function handle(LinkFileDisk $held): void
    {
        $held->dropOldFile($this->linkId, $this->fileId);
    }
}
