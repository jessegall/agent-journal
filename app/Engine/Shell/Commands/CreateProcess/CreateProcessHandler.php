<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(CreateProcessCommand::class)]
final readonly class CreateProcessHandler extends CommandHandler
{
    /**
     * Creates the process for the actor with the command of the shell call.
     */
    public function handle(CreateProcessCommand $command, Actor $actor): Process
    {
        return Process::create($actor, $command->runId, $command->call);
    }
}
