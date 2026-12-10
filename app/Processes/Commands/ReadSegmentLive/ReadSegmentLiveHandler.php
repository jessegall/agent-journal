<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadSegmentLive;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\AdvanceLiveReader\AdvanceLiveReaderCommand;
use App\Processes\Data\LiveSegmentInterpretation;
use App\Processes\Models\SegmentRun;
use Generator;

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
