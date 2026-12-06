<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopLeftoverProcesses;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Exceptions\RetryRefused;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class StopLeftoverProcessesHandler implements CommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private ProcessRunResolver $processRunResolver) {}

    /**
     * @throws RetryRefused
     */
    public function handle(StopLeftoverProcessesCommand $command): string
    {
        $run = $this->processRunResolver->forAnyoneWithId($command->runId)->one()->resolve();
        $run->stopLeftoverProcesses();

        return $run->getKey();
    }
}
