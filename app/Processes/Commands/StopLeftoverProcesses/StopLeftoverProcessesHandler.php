<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopLeftoverProcesses;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Exceptions\RetryRefused;
use App\Resolvers\Processes\ProcessRunResolver;

final readonly class StopLeftoverProcessesHandler implements CommandHandler
{
    /**
     * @throws RetryRefused
     */
    public function handle(StopLeftoverProcessesCommand $command): string
    {
        $run = ProcessRunResolver::acrossActors($command->runId)->locked()->one()->resolve();
        $run->stopLeftoverProcesses();

        return $run->getKey();
    }
}
