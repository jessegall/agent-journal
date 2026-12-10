<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadOutputTail;

use App\Deprecated\Processes\Data\OutputTail;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\ProcessCommand;

/**
 * Reads the last lines of one stream of a run's segment and records the byte range the actor was shown.
 *
 * @extends ProcessCommand<OutputTail>
 *
 * @deprecated
 */
final readonly class ReadOutputTailCommand extends ProcessCommand
{
    public function __construct(
        public string $processRunId,
        public OutputStream $stream,
        public int $segment,
        public int $lines,
    ) {}
}
