<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Data\ReaderCheckpoint;
use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Processes\Dtos\OutputWindow;
use App\Deprecated\Processes\Dtos\ReplayedOutput;
use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Resources\ReaderRevisionResource;
use App\Deprecated\Processes\StoredOutput;
use App\Deprecated\Processes\DeclarativeReader;

/**
 * Replays a reader revision over every stream a segment wrote, from its stored committed chunks, as a proof and an
 * assessment both read a run.
 *
 * @deprecated
 */
final readonly class ReaderReplay
{
    public function __construct(private StoredOutput $output) {}

    /**
     * The reader replayed over the outputs, finished at the segment's end.
     *
     * @param  list<OutputWindow>  $outputs
     */
    public function replay(
        ReaderRevisionResource $reader,
        VerificationContract $contract,
        array $outputs,
        SegmentEnd $end,
    ): ReplayedOutput {
        $replay = new DeclarativeReader($reader->definition, $contract->output, $reader->id);
        $checkpoint = new ReaderCheckpoint();

        foreach ($outputs as $output) {
            $checkpoint = $replay->read($checkpoint, ...$this->output->framesOf($output));
        }

        return new ReplayedOutput($checkpoint, $replay->finish($checkpoint, $end));
    }
}
