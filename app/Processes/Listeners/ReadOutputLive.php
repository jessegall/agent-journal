<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Commands\ReadSegmentLive\ReadSegmentLiveCommand;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Models\SegmentRun;
use App\Processes\SegmentAssessor;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

/**
 * A committed chunk of a check's segment is read at once by the segment's approved reader; a segment with no approved pair is
 * left to its activity view.
 */
#[InCommandTransaction]
final readonly class ReadOutputLive implements Listener
{
    /**
     * @param  SegmentRunResolver<Option<SegmentRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('segmentRunId')]
        private SegmentRunResolver $run,

        // ----------[ Dependencies ]----------

        private SegmentAssessor $assessments,
        private CommandBus $commands,

    ) {}

    public function handle(OutputChunkCommitted $committed): void
    {
        $found = $this->run->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $segment = $found->get();

        if ($this->hasNoAssessment($segment)) {
            return;
        }

        $this->commands->run(new ReadSegmentLiveCommand($segment->id));
    }

    private function hasNoAssessment(\App\Processes\Models\SegmentRun $segment): bool
    {
        return $this->assessments->pairOf($segment) === [];
    }
}
