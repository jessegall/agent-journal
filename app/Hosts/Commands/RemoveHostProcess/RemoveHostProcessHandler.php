<?php

declare(strict_types=1);

namespace App\Hosts\Commands\RemoveHostProcess;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\Commands\RemoveHostContainer\RemoveHostContainerCommand;
use App\Models\Hosts\HostProcess;
use Generator;

final readonly class RemoveHostProcessHandler implements CommandHandler
{
    /**
     * @return Generator<int, RemoveHostContainerCommand, string, string>
     */
    public function handle(RemoveHostProcessCommand $command): Generator
    {
        $process = HostProcess::findLocked($command->processId);

        return yield new RemoveHostContainerCommand($process->host_id, $process->container_name);
    }
}
