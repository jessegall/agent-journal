<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use Domain\Plugins\Dto\LinkedFolderScript;

/**
 * Runs scripts on the machine that holds the folder a project is linked to. A domain with a program there implements
 * it and lists its class in its extensions.
 */
interface LinkedFolderShell
{
    /**
     * Has the machine of the project's linked folder run the script; whether one is connected to run it.
     */
    public function run(string $projectId, LinkedFolderScript $script): bool;

    /**
     * Whether the script of the process waits to start on its machine or runs there.
     */
    public function isRunning(string $processId): bool;

    /**
     * Has the machine stop the script of the process and all it started; one that ended stays as it is.
     */
    public function stop(string $processId): void;
}
