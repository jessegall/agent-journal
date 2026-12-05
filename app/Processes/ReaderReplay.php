<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Dtos\ReplayedOutput;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\SegmentRun;

/**
 * Replays a reader revision over every stream a segment wrote, from its stored committed chunks, as a proof and an
 * assessment both read a run.
 */
final readonly class ReaderReplay
{
    public function __construct(private StoredOutput $output) {}

    public function replay(ReaderRevision $reader, VerificationContract $contract, SegmentRun $segment): ReplayedOutput
    {
        $replay = new DeclarativeReader($reader->definition, $contract->output, $reader->id);
        $checkpoint = new ReaderCheckpoint();

        foreach ($segment->recordedStreams() as $stream) {
            $checkpoint = $replay->read($checkpoint, ...$this->output->frames($segment, $stream, 0));
        }

        return new ReplayedOutput($checkpoint, $replay->finish($checkpoint, $segment->end));
    }
}
