<?php

declare(strict_types=1);

namespace App\Processes\Support\Reads\Contracts;

use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Models\SegmentRun;
use App\Processes\Support\Reads\Dtos\OutputPosition;

/**
 * Keeps every byte a segment writes, from byte zero.
 */
interface OutputRecorder
{
    /**
     * Keeps the captured chunk of output, and gives where it was written.
     */
    public function append(CapturedChunk $chunk): OutputPosition;

    /**
     * Closes the segment's output once it ended.
     */
    public function finish(SegmentRun $segment, SegmentEnd $end): void;
}
