<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Drivers\Jobs\BuildEveryAgentImage;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has the images of the agents looked at each time the journal starts, so no sign-in or first turn waits for a build.
 */
final readonly class BuildImagesAtStart
{
    /**
     * The command of the scheduler, which starts with the journal and anew after each update.
     */
    private const string SCHEDULER = 'schedule:work';

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Sends the job when the command is that of the scheduler; the scheduler starts also when that fails.
     */
    public function handle(CommandStarting $event): void
    {
        if ($event->command === self::SCHEDULER) {
            rescue(fn (): mixed => $this->jobs->dispatch(new BuildEveryAgentImage()));
        }
    }
}
