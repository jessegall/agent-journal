<?php

declare(strict_types=1);

namespace App\Drivers\Console;

use App\Drivers\Jobs\BuildEveryAgentImage;
use Illuminate\Console\Command;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues the build of every agent image, which an install or an update requests at its end.
 */
final class AgentImageBuildStarter extends Command
{
    protected $signature = 'agent-images:build';

    protected $description = 'Queue the build of the agent image of every account provider';

    /**
     * Queues the build on the connection and queue the job names, so an image worker runs it.
     */
    public function handle(Dispatcher $jobs): int
    {
        $jobs->dispatch(new BuildEveryAgentImage());

        return self::SUCCESS;
    }
}
