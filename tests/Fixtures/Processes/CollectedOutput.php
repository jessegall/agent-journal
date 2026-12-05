<?php

declare(strict_types=1);

namespace Tests\Fixtures\Processes;

use App\Processes\Models\SegmentRun;
use App\Processes\Support\Reads\Contracts\OutputRecorder;
use App\Processes\Support\Reads\Dtos\OutputPosition;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentEnd;

/**
 * An output recorder for tests: it keeps each segment's bytes per stream in memory.
 */
final class CollectedOutput implements OutputRecorder
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $bytes = [];

    public function append(CapturedChunk $chunk): OutputPosition
    {
        $this->bytes[$chunk->segment->id][$chunk->stream->value] = ($this->bytes[$chunk->segment->id][$chunk->stream->value]
            ?? '').$chunk->bytes;

        return new OutputPosition($chunk->stream, strlen($this->bytes[$chunk->segment->id][$chunk->stream->value]));
    }

    public function finish(SegmentRun $segment, SegmentEnd $end): void {}

    public function stdoutOf(SegmentRun $segment): string
    {
        return $this->bytes[$segment->id]['stdout'] ?? '';
    }
}
