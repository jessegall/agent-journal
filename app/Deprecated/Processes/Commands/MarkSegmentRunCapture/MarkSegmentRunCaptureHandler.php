<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MarkSegmentRunCapture;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;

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
