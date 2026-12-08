<?php

declare(strict_types=1);

namespace App\Processes\Commands\StopLeftoverProcesses;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Exceptions\RetryRefused;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

final readonly class StopLeftoverProcessesHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @throws RetryRefused
     */
    public function handle(StopLeftoverProcessesCommand $command): ProcessRun
    {
        $run = $this->run->resolve();

        $run->stopLeftoverProcesses();

        return $run;
    }
}
