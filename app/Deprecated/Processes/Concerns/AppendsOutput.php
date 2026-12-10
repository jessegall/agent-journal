<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Concerns;

use App\Deprecated\Processes\Dtos\CapturedChunk;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Support\Reads\Dtos\OutputPosition;
use Carbon\CarbonImmutable;
use PhpOption\Option;

/**
 * Appends bytes a segment wrote to one of its streams: the chunk file is written first, then its row, so a row never
 * points at bytes that are not stored. The class using it takes an OutputRecorder named recorder.
 *
 * @deprecated
 */
trait AppendsOutput
{
    /**
     * How many bytes of the segment's stream are stored already.
     */
    private function storedLengthOf(SegmentRun $segment, OutputStream $stream): int
    {
        return Option::fromArraysValue($segment->stream_offsets, $stream->value)->getOrElse(0);
    }

    private function appendOutput(SegmentRun $segment, OutputStream $stream, string $bytes): OutputPosition
    {
        $offset = $this->storedLengthOf($segment, $stream);
        $path = $this->recorder->writeChunk($segment->process_run_id, $segment->id, $stream, $offset, $bytes);
        $chunk = new CapturedChunk($segment, $stream, $bytes, CarbonImmutable::now());
        $stored = $segment->createOutputChunk($chunk, $offset, $path);
        $segment->captureUpTo($stored);

        return new OutputPosition($stream, $offset + $stored->length);
    }
}
