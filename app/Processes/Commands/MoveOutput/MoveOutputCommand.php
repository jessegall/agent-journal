<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutput;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * The actor who runs a timed command moves it on once it outlasted the foreground wait: the run goes on under a
 * number the agent reads it by, or, when it ended first, its result answers and it gets no number.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(MoveOutputHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class MoveOutputCommand extends ProcessCommand
{
    public function __construct(public string $runId) {}
}
