<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Domain\Plugins\Dto\LinkedFolderCommand;

/**
 * Runs commands on the computer that holds the folder a project is linked to. A domain with a program there implements
 * it and lists its class in its extensions.
 */
interface LinkedFolderShell
{
    /**
     * Has the computer of the project's linked folder run the command; whether one is connected to run it.
     */
    public function run(string $projectId, LinkedFolderCommand $command): bool;
}
