<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Commands\ReadSegmentLive\ReadSegmentLiveCommand;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Models\SegmentRun;
use App\Processes\SegmentAssessments;

/**
 * A committed chunk of a check's segment is read at once by the segment's approved reader; a segment with no approved pair is
 * left to its activity view.
 */
#[InCommandTransaction]
final readonly class ReadOutputLive implements Listener
{
    public function __construct(private SegmentAssessments $assessments, private CommandBus $commands) {}

    public function handle(OutputChunkCommitted $committed): void
    {
        $segment = SegmentRun::query()->whereKey($committed->segmentRunId)->first();

        if ($segment === null || $this->assessments->pairOf($segment) === []) {
            return;
        }

        $this->commands->run(new ReadSegmentLiveCommand($segment->id));
    }
}
