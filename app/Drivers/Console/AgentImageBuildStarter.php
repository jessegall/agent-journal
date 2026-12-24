<?php

declare(strict_types=1);

namespace App\Drivers\Console;

use App\Drivers\Jobs\BuildEveryAgentImage;
use App\Drivers\Jobs\RunDriverUpdate;
use Illuminate\Console\Command;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues the build of every agent image and the look for newer drivers, which an install or an update requests at its
 * end.
 */
final class AgentImageBuildStarter extends Command
{
    protected $signature = 'agent-images:build';

    protected $description = 'Queue the build of the agent image of every account provider';

    /**
     * Queues both on the connection and queue the jobs name, so an image worker runs them.
     */
    public function handle(Dispatcher $jobs): int
    {
        $jobs->dispatch(new BuildEveryAgentImage());
        $jobs->dispatch(new RunDriverUpdate());

        return self::SUCCESS;
    }
}
