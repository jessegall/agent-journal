<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartFolderWork;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Support\MachineFolder;

#[Handles(StartFolderWorkCommand::class)]
final readonly class StartFolderWorkHandler extends CommandHandler
{
    public function __construct(private MachineFolder $folder) {}

    /**
     * Hands the command to the machine of the agent's folder.
     */
    public function handle(StartFolderWorkCommand $command, Actor $actor): FolderWorkData
    {
        return $this->folder->startOwnCommand($actor, $command->line);
    }
}
