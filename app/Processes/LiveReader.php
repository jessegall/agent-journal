<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Dtos\OutputFrame;
use App\Processes\Data\OutputProblem;
use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\PartRun;
use App\Processes\Models\ReaderPosition;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The live reading of a part's output: on from the committed offset of its live position, at most a slice of each
 * stream at a time, with nothing done when it already holds every committed byte.
 */
final readonly class LiveReader
{
    /**
     * The most bytes of one stream the reader takes in at once.
     */
    public const int SLICE_BYTE_LIMIT = 65536;

    /**
     * The most slices one read takes in; what is left waits for the next chunk or the catch-up scan.
     */
    public const int SLICE_LIMIT = 64;

    public function __construct(
        private PartAssessments $assessments,
        private StoredOutput $output,
        private RunUpdates $updates,
        private LoggerInterface $log,
    ) {}

    /**
     * Reads the locked part on from its live position, a slice at a time, and answers the position's interpretation;
     * a part with no reader answers nothing, and a reader that throws fails its position alone.
     */
    public function read(PartRun $part): string
    {
        $pairs = $this->assessments->pairOf($part);

        if ($pairs === []) {
            return '';
        }

        $position = ReaderPosition::findOf($part, $pairs[0]->reader);

        if ($position->hasFailed()) {
            return $position->interpretation->value;
        }

        $definition = $pairs[0]->reader->definition;
        $reader = new DeclarativeReader($definition, $pairs[0]->contract->output, $position->reader_revision_id);
        $checkpoint = $position->checkpoint;

        if ($this->isCaughtUp($part, $checkpoint)) {
            return $position->interpretation->value;
        }

        try {
            $checkpoint = $this->readSlices($part, $reader, $checkpoint);
        } catch (Throwable $failure) {
            $this->log->error(
                "The live reader of part run {$part->id} failed: "
                    .$failure::class.": {$failure->getMessage()}",
                ['part_run' => $part->id, 'exception' => $failure],
            );

            $position->markFailed();

            return $position->interpretation->value;
        }

        $position->advance($checkpoint);
        $this->updates->progressed($part);

        if (array_any($checkpoint->problems, fn (OutputProblem $problem) => $problem->code->isReaderFailure())) {
            $position->markFailed();
        }

        return $position->interpretation->value;
    }

    /**
     * Reads every stream on from its offset, at most a slice at a time, until the reader holds every committed byte
     * or has taken its most slices.
     */
    private function readSlices(PartRun $part, DeclarativeReader $reader, ReaderCheckpoint $from): ReaderCheckpoint
    {
        $read = $from;

        for ($slice = 0; $slice < self::SLICE_LIMIT && ! $this->isCaughtUp($part, $read); $slice++) {
            foreach ($part->recordedStreams() as $stream) {
                $offset = $read->offsetOf($stream);
                $bytes = $this->output->range($part, $stream, $offset, self::SLICE_BYTE_LIMIT);

                if ($bytes !== '') {
                    $read = $reader->read($read, new OutputFrame($stream, $offset, $bytes));
                }
            }
        }

        return $read;
    }

    /**
     * Whether the reader holds every byte the part has committed, so a repeated read has nothing to do.
     */
    private function isCaughtUp(PartRun $part, ReaderCheckpoint $checkpoint): bool
    {
        return array_all(
            $part->recordedStreams(),
            fn (OutputStream $stream) => $checkpoint->offsetOf($stream) >= $part->committedLengthOf($stream),
        );
    }
}
