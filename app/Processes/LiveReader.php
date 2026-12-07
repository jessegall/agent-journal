<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Data\OutputProblem;
use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Dtos\ApprovedPair;
use App\Processes\Dtos\OutputFrame;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\PositionPurpose;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\SegmentRun;
use PhpOption\Option;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The live reading of a segment's output: on from the committed offset of its live position, at most a slice of each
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

        // ----------[ Resolvers ]----------

        // ----------[ Dependencies ]----------

        private SegmentAssessor $assessments,
        private StoredOutput $output,
        private RunUpdateSender $updates,
        private LoggerInterface $log,

    ) {}

    /**
     * Reads the locked segment on from its live position, a slice at a time, and answers the position's interpretation;
     * a segment with no reader answers nothing, and a reader that throws fails its position alone.
     */
    public function read(SegmentRun $segment): string
    {
        $pairs = $this->assessments->pairOf($segment);

        if (! $this->hasPairs($pairs)) {
            return '';
        }

        $pair = $pairs[0];
        $position = $this->livePosition($segment, $pair);

        if ($position->hasFailed()) {
            return $position->interpretation->value;
        }

        return $this->advanceReader($segment, $pair, $position);
    }

    /**
     * Reads every stream on from its offset, at most a slice at a time, until the reader holds every committed byte
     * or has taken its most slices.
     */
    private function readSlices(
        SegmentRun $segment,
        DeclarativeReader $reader,
        ReaderCheckpoint $from,
    ): ReaderCheckpoint {
        $read = $from;

        for ($slice = 0; $slice < self::SLICE_LIMIT && ! $this->isCaughtUp($segment, $read); $slice++) {
            foreach ($segment->recordedStreams() as $stream) {
                $offset = $read->offsetOf($stream);
                $bytes = $this->output->range($segment, $stream, $offset, self::SLICE_BYTE_LIMIT);

                if ($this->hasOutputBytes($bytes)) {
                    $read = $reader->read($read, new OutputFrame($stream, $offset, $bytes));
                }
            }
        }

        return $read;
    }

    /**
     * Whether the reader holds every byte the segment has committed, so a repeated read has nothing to do.
     */
    private function isCaughtUp(SegmentRun $segment, ReaderCheckpoint $checkpoint): bool
    {
        return array_all(
            $segment->recordedStreams(),
            fn (OutputStream $stream) => $checkpoint->offsetOf($stream) >= $segment->committedLengthOf($stream),
        );
    }

    private function advanceReader(SegmentRun $segment, ApprovedPair $pair, ReaderPosition $position): string
    {
        $definition = $pair->reader->definition;
        $reader = new DeclarativeReader($definition, $pair->contract->output, $position->reader_revision_id);
        $checkpoint = $position->checkpoint;

        if ($this->isCaughtUp($segment, $checkpoint)) {
            return $position->interpretation->value;
        }

        try {
            $checkpoint = $this->readSlices($segment, $reader, $checkpoint);
        } catch (Throwable $failure) {
            $this->log->error(
                "The live reader of segment run {$segment->id} failed: "
                    .$failure::class.": {$failure->getMessage()}",
                ['segment_run' => $segment->id, 'exception' => $failure],
            );

            $position->markFailed();

            return $position->interpretation->value;
        }

        $position->advance($checkpoint);
        $this->updates->progressed($segment);

        if ($this->hasReaderFailure($checkpoint)) {
            $position->markFailed();
        }

        return $position->interpretation->value;
    }

    private function hasReaderFailure(ReaderCheckpoint $checkpoint): bool
    {
        return array_any($checkpoint->problems, fn (OutputProblem $problem) => $problem->code->isReaderFailure());
    }

    private function livePosition(SegmentRun $segment, ApprovedPair $pair): ReaderPosition
    {
        $reader = $pair->reader;

        $existing = Option::fromValue($segment->positionFor($reader, PositionPurpose::Live)->first());

        return $existing->getOrCall(fn (): ReaderPosition => $reader->createReaderPosition($segment, PositionPurpose::Live, new ReaderCheckpoint()));
    }

    /**
     * @param  array<array-key, mixed>  $pairs
     *
     * @phpstan-assert-if-true !array{} $pairs
     */
    private function hasPairs(array $pairs): bool
    {
        return $pairs !== [];
    }

    /** @phpstan-assert-if-true !'' $bytes */
    private function hasOutputBytes(string $bytes): bool
    {
        return $bytes !== '';
    }
}
