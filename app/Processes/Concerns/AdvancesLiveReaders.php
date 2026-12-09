<?php

declare(strict_types=1);

namespace App\Processes\Concerns;

use App\Processes\Data\OutputProblem;
use App\Processes\Data\ReaderCheckpoint;
use App\Processes\DeclarativeReader;
use App\Processes\Dtos\ApprovedPair;
use App\Processes\Dtos\OutputFrame;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\PositionPurpose;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\SegmentRun;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads a locked segment on from its live position with its approved reader, a slice at a time. The class using it
 * takes what ResolvesProjectRules names, a StoredOutput named output, a RunUpdateThrottle named updateThrottle and a
 * LoggerInterface named log.
 */
trait AdvancesLiveReaders
{
    use FindsApprovedPairs;

    /**
     * The most bytes of one stream the reader takes in at once.
     */
    public const int SLICE_BYTE_LIMIT = 65536;

    /**
     * The most slices one read takes in; what is left waits for the next chunk or the catch-up scan.
     */
    public const int SLICE_LIMIT = 64;

    /**
     * Reads the locked segment on from its live position, a slice at a time, and answers the position's interpretation;
     * a segment with no reader answers nothing, and a reader that throws fails its position alone.
     */
    private function readLive(SegmentRun $segment): string
    {
        $pairs = $this->approvedPairOf($segment);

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
                $window = $segment->outputWindow($stream, $offset, self::SLICE_BYTE_LIMIT);
                $bytes = $this->output->bytesOf($window);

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
        $this->publishProgress($segment);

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

        $existing = $segment->positionFor($reader, PositionPurpose::Live)->first();

        if ($existing !== null) {
            return $existing;
        }

        return $reader->createReaderPosition($segment, PositionPurpose::Live, new ReaderCheckpoint());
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

    /**
     * @phpstan-assert-if-true !'' $bytes
     */
    private function hasOutputBytes(string $bytes): bool
    {
        return $bytes !== '';
    }

    /**
     * Counts a live update of the segment's run unless one went out within the last second.
     */
    private function publishProgress(SegmentRun $segment): void
    {
        if ($this->updateThrottle->isDue($segment->process_run_id)) {
            $segment->run->countUpdateOf($segment->id);
        }
    }
}
