<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Sessions\Events\FileChangesRecorded;
use Domain\Projects\Jobs\TellReadersOfChanges;
use Domain\Projects\Support\ListedPlaces;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Keeps the lists of names right as agents change files, while somebody searched lately.
 */
final readonly class TellReadersOfChangedFiles
{
    public function __construct(private ListedPlaces $listed, private Dispatcher $jobs) {}

    /**
     * Sends the changed paths on to the reader of the folder.
     */
    public function handle(FileChangesRecorded $changes): void
    {
        $paths = array_values(array_unique([...$changes->paths, ...$changes->movedFromPaths]));

        if ($paths !== [] && $this->listed->hasAny()) {
            $this->jobs->dispatch(new TellReadersOfChanges($changes->actorId, $paths));
        }
    }
}
