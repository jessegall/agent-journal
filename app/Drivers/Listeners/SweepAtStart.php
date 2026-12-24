<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Drivers\Jobs\SweepAgentContainers;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has the containers of agents swept once the journal starts, as what they ran may have lost its command meanwhile.
 */
final readonly class SweepAtStart
{
    /**
     * The command of the scheduler, which starts with the journal and runs as long as it does.
     */
    private const string SCHEDULER = 'schedule:work';

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Sends the job when the command is that of the scheduler. The scheduler starts also when the queue takes no job yet;
     * its own round follows within minutes.
     */
    public function handle(CommandStarting $event): void
    {
        if ($event->command === self::SCHEDULER) {
            rescue(fn (): mixed => $this->jobs->dispatch(new SweepAgentContainers()));
        }
    }
}
