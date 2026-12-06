<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Commands\ReadSegmentLive\ReadSegmentLiveCommand;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\SegmentAssessments;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * A committed chunk of a check's segment is read at once by the segment's approved reader; a segment with no approved pair is
 * left to its activity view.
 */
#[InCommandTransaction]
final readonly class ReadOutputLive implements Listener
{
    public function __construct(
        private SegmentAssessments $assessments,
        private CommandBus $commands,
        #[Resolver]
        private SegmentRunResolver $segmentRunResolver,
    ) {}

    public function handle(OutputChunkCommitted $committed): void
    {
        $found = $this->segmentRunResolver->optionalById($committed->segmentRunId)->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $segment = $found->get();

        if ($this->assessments->pairOf($segment) === []) {
            return;
        }

        $this->commands->run(new ReadSegmentLiveCommand($segment->id));
    }
}
