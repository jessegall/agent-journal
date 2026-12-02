<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Data\NumberedOutputRead;
use App\Processes\Enums\OutputStream;
use App\Processes\Policies\ProcessPolicy;
use App\Support\Command;

/**
 * Reads a numbered output as the agent was told of it: its run, how each part ended and the last lines of its newest
 * part.
 *
 * @extends Command<NumberedOutputRead>
 */
#[Authorize(ProcessPolicy::class, AccessType::Read)]
final readonly class ReadNumberedOutputCommand extends Command
{
    public function __construct(public int $number, public OutputStream $stream, public int $lines) {}
}
