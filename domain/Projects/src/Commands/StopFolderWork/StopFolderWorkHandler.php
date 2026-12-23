<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StopFolderWork;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Support\MachineFolder;

#[Handles(StopFolderWorkCommand::class)]
final readonly class StopFolderWorkHandler extends CommandHandler
{
    public function __construct(private MachineFolder $folder) {}

    /**
     * Marks the command to be ended when it is the agent's, and gives its id.
     */
    public function handle(StopFolderWorkCommand $command, Actor $actor): string
    {
        $this->folder->stop($actor, $command->workId);

        return $command->workId;
    }
}
