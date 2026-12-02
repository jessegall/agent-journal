<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Processes\MovedOutput;
use App\Api\Processes\MoveOutputPayload;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Processes\Commands\MoveOutput\MoveOutputCommand;
use App\Processes\Models\ProcessRun;

/**
 * Moves the run on under its number for the observer whose wait ran out.
 */
final readonly class MoveOutputController
{
    #[Dispatches(MoveOutputCommand::class)]
    public function __invoke(MoveOutputPayload $call, ProcessRun $processRun, CommandBus $commands): MovedOutput
    {
        return new MovedOutput($commands->run(new MoveOutputCommand($processRun->id)));
    }
}
