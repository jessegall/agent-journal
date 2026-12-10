<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkSegmentRunCapture;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * Makes the one change of the segment run its command names.
 *
 * @deprecated
 */
final readonly class MarkSegmentRunCaptureHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkSegmentRunCaptureCommand $command): void
    {
        $segmentRun = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve()->getSegmentRun($command->segmentRunId);

        $segmentRun->markCapture($command->status);
    }
}
