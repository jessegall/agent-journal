<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\LoseSegmentRun;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\LoseSegmentRun\LoseSegmentRunCommand;

/**
 * Loses the segment, whoever started its run.
 *
 * @deprecated
 */
final readonly class LoseSegmentRunHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(LoseSegmentRunCommand $command): void
    {
        $segment = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve()->getSegmentRun($command->segmentRunId);

        $segment->lose();
    }
}
