<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkSegmentRunCapture;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

/**
 * Makes the one change of the segment run its command names.
 */
final readonly class MarkSegmentRunCaptureHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MarkSegmentRunCaptureCommand $command): void
    {
        $segmentRun = $this->run->resolve()->getSegmentRun($command->segmentRunId);

        $segmentRun->markCapture($command->status);
    }
}
