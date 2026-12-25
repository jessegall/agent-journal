<?php

declare(strict_types=1);

namespace App\Drivers\Jobs;

use App\Drivers\AgentFolderCleaner;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Publishing\Contracts\FilePublisher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the files of an actor that works no more, whose container went when it became offline. A worker does it, as
 * only that may write in all folders shared with agents.
 */
final class RemoveFilesOfRetiredActor implements BusMessage, ShouldQueue
{
    public function __construct(public readonly string $actorId) {}

    /**
     * Removes what the journal shared with its container, and every version of the files it was given.
     */
    public function handle(AgentFolderCleaner $folders, FilePublisher $publisher): void
    {
        $folders->remove($this->actorId);

        $publisher->delete($this->actorId);
    }
}
