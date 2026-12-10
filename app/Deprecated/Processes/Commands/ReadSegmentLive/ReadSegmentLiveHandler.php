<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadSegmentLive;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\AdvanceLiveReader\AdvanceLiveReaderCommand;
use App\Deprecated\Processes\Data\LiveSegmentInterpretation;
use App\Deprecated\Processes\Models\SegmentRun;
use Generator;
use App\Deprecated\Processes\Commands\ReadSegmentLive\ReadSegmentLiveCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Reads the caller's own segment on with its live reader and answers what it reads so far.
 */
final readonly class ReadSegmentLiveHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AdvanceLiveReaderCommand, mixed, LiveSegmentInterpretation>
     */
    public function handle(ReadSegmentLiveCommand $command): Generator
    {
        $segment = SegmentRun::ownedForUpdate($command->segmentRunId);
        $advance = new AdvanceLiveReaderCommand($segment->process_run_id, $segment->id);

        return yield from $this->childResult($advance);
    }
}
