<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadOutputTail;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Data\OutputTail;
use App\Processes\Enums\OutputStream;
use App\Processes\Policies\ProcessPolicy;

/**
 * Reads the last lines of one stream of a run's segment and records the byte range the actor was shown.
 *
 * @extends Command<OutputTail>
 */
#[Authorize(ProcessPolicy::class, AccessType::Read)]
final readonly class ReadOutputTailCommand extends Command
{
    public function __construct(
        public string $processRunId,
        public int $segment,
        public OutputStream $stream,
        public int $lines,
    ) {}
}
