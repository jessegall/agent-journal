<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkSegmentRunCapture;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Makes the one change of the segment run its command names.
 */
final readonly class MarkSegmentRunCaptureHandler implements CommandHandler
{
    /**
     * @param  SegmentRunResolver<SegmentRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('segmentRunId'), Lock]
        private SegmentRunResolver $run,

    ) {}

    public function handle(MarkSegmentRunCaptureCommand $command): void
    {
        $segmentRun = $this->run->resolve();

        $segmentRun->markCapture($command->status);
    }
}
