<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\AssessSegmentOutput;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\RecordSegmentAssessment\RecordSegmentAssessmentCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use PhpOption\Option;
use App\Deprecated\Processes\Commands\AssessSegmentOutput\AssessSegmentOutputCommand;

// ----------[ Attributes ]----------

/**
 * @deprecated
 */
#[Atomic]

/**
 * Assesses an ended segment with its operation's approved pair; a segment with no approved proven reader awaits its reader.
 */
final readonly class AssessSegmentOutputHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, RecordSegmentAssessmentCommand, mixed, Option<RecordIdentity>>
     */
    public function handle(AssessSegmentOutputCommand $command): Generator
    {
        return yield from $this->child(new RecordSegmentAssessmentCommand($command->processRunId, $command->segmentRunId));
    }
}
