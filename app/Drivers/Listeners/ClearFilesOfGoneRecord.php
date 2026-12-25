<?php

declare(strict_types=1);

namespace App\Drivers\Listeners;

use App\Drivers\Jobs\RemoveFilesOfPrunedProcess;
use App\Drivers\Jobs\RemoveFilesOfRetiredActor;
use App\Engine\Shell\Events\ProcessesPruned;
use App\Events\ActorRetired;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has the files in the folders shared with agents removed once the records they belong to are gone.
 */
final readonly class ClearFilesOfGoneRecord
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Sends the job for the files of the actor, or for those of the processes.
     */
    public function handle(ActorRetired|ProcessesPruned $gone): void
    {
        if ($gone instanceof ActorRetired) {
            $this->jobs->dispatch(new RemoveFilesOfRetiredActor($gone->actorId));

            return;
        }

        $this->jobs->dispatch(new RemoveFilesOfPrunedProcess($gone->processIds));
    }
}
