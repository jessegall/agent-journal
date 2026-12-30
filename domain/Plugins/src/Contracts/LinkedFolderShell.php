<?php

declare(strict_types=1);

namespace Domain\Plugins\Contracts;

use App\Engine\Options\Option;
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
     * Has the machine the agent works on run the script; whether one is connected to run it.
     */
    public function runFor(string $actorId, LinkedFolderScript $script): bool;

    /**
     * Whether the script of the process waits to start on its machine or runs there.
     */
    public function isRunning(string $processId): bool;

    /**
     * What the script of the process printed so far; none while it printed nothing.
     *
     * @param  string  $processId
     * @return Option<string>
     */
    public function printedBy(string $processId): Option;

    /**
     * Has the machine stop the script of the process and all it started; one that ended stays as it is.
     */
    public function stop(string $processId): void;
}
