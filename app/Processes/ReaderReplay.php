<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Dtos\OutputWindow;
use App\Processes\Dtos\ReplayedOutput;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Resources\ReaderRevisionResource;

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
