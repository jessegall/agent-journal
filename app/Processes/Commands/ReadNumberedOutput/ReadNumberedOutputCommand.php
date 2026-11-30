<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Agents\Enums\AccessType;
use App\Api\Processes\OutputTail;
use App\Attributes\Commands\Authorize;
use App\Policies\ProcessPolicy;
use App\Processes\Enums\OutputStream;
use App\Support\Command;

/**
 * Reads the last lines of a numbered output: the command of its run that started last, as the agent was told of it.
 *
 * @extends Command<OutputTail>
 */
#[Authorize(ProcessPolicy::class, AccessType::Read)]
final readonly class ReadNumberedOutputCommand extends Command
{
    public function __construct(public int $number, public OutputStream $stream, public int $lines) {}
}
