<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Processes\ReadRunProgressPayload;
use App\Api\Processes\RunProgress;
use App\Processes\Models\ProcessRun;

/**
 * Answers how far a run is for the observer waiting on it.
 */
final readonly class ReadRunProgressController
{
    public function __invoke(ReadRunProgressPayload $call, ProcessRun $processRun): RunProgress
    {
        return RunProgress::from([
            'hasEnded' => $processRun->hasEnded() || $processRun->lifecycle->isFinal(),
            'isTimed' => $processRun->isTimed(),
            'foregroundSecondsLeft' => $processRun->foreground_seconds_left,
            'hasMovedOn' => $processRun->hasMovedOn(),
            'readerSecondsLeft' => $processRun->reader_seconds_left,
        ]);
    }
}
