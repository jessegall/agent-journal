<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadOutputTail;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Data\OutputTail;
use App\Processes\Enums\OutputStream;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * Reads the last lines of one stream of a run's segment and records the byte range the actor was shown.
 *
 * @extends ProcessCommand<OutputTail>
 */
#[HandledBy(ReadOutputTailHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Read)]
final readonly class ReadOutputTailCommand extends ProcessCommand
{
    public function __construct(
        public string $processRunId,
        public OutputStream $stream,
        public int $segment,
        public int $lines,
    ) {}
}
