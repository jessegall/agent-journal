<?php

declare(strict_types=1);

namespace App\Processes\Commands\StartSegmentRun;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * Records that a segment of a run started on a host, with its process id when it has one of its own. Only recording a
 * run's events and recording a shipped sample run it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(StartSegmentRunHandler::class)]
final readonly class StartSegmentRunCommand extends ProcessCommand
{
    public function __construct(
        public string $processRunId,
        public string $segmentRunId,
        public string $host,
        public int|null $pid = null,
    ) {}
}
