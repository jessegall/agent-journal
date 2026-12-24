<?php

declare(strict_types=1);

namespace App\Engine\Shell\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tries again to start the command that waits for free memory at the front of the line.
 */
final readonly class TryProcessLineAgain implements Job, ShouldQueue
{
    /**
     * Fills the places in the line, as far as there is memory now.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new FillProcessLineCommand());
    }
}
