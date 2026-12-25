<?php

declare(strict_types=1);

namespace App\Drivers\Jobs;

use App\Drivers\AgentFolderCleaner;
use App\Engine\Bus\Contracts\BusMessage;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the logs and other files of processes the journal no longer keeps.
 */
final class RemoveFilesOfPrunedProcess implements BusMessage, ShouldQueue
{
    /**
     * @param  list<string>  $processIds
     */
    public function __construct(public readonly array $processIds) {}

    /**
     * Removes them from the folders of all agents.
     */
    public function handle(AgentFolderCleaner $folders): void
    {
        $folders->removeFilesOfProcesses($this->processIds);
    }
}
