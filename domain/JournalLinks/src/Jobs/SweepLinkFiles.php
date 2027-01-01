<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\JournalLinks\Support\LinkFileDisk;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the files that waited longer than a day, which a lost job left behind.
 */
#[RunEvery(1440)]
#[Queue('long'), Connection('long')]
final class SweepLinkFiles implements BusMessage, ShouldQueue
{
    /**
     * Looks at every held file.
     */
    public function handle(LinkFileDisk $held): void
    {
        $held->dropOld();
    }
}
