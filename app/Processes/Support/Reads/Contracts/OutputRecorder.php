<?php

declare(strict_types=1);

namespace App\Processes\Support\Reads\Contracts;

use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\PartEnd;
use App\Processes\Models\PartRun;
use App\Processes\Support\Reads\Dtos\OutputPosition;

/**
 * Keeps every byte a part writes, from byte zero.
 */
interface OutputRecorder
{
    /**
     * Keeps the captured chunk of output, and gives where it was written.
     */
    public function append(CapturedChunk $chunk): OutputPosition;

    /**
     * Closes the part's output once it ended.
     */
    public function finish(PartRun $part, PartEnd $end): void;
}
