<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Sharing\Commands\SweepSharedLinks\SweepSharedLinksCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Ends expired links and links whose record is gone, and lets go of what ended links leave behind.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class SweepSharedLinks implements ShouldQueue
{
    use Queueable;

    /**
     * Sweeps a bounded number.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new SweepSharedLinksCommand());
    }
}
