<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Support\ListedPlaces;
use Domain\Projects\Support\ProjectFileReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Notifies the reader of the files an agent works in which of them changed, when it may hold a list of their names.
 */
final class TellReadersOfChanges implements BusMessage, ShouldQueue
{
    /**
     * The line that is for reading files alone.
     */
    public string $connection = 'files';

    public bool $afterCommit = true;

    /**
     * @param  string  $actorId  the agent whose files changed
     * @param  list<string>  $paths  the files by their path from the folder it works in
     */
    public function __construct(
        public readonly string $actorId,
        public readonly array $paths,
    ) {}

    /**
     * Notifies the reader that runs there; one that does not lists the files anew when it starts.
     */
    public function handle(WorkingProjectReader $projects, ProjectFileReader $files, ListedPlaces $listed): void
    {
        foreach ($projects->projectOf($this->actorId) as $projectId) {
            $place = $files->copyOf($projectId, $this->actorId)
                ->getOrCall(static fn (): FilesPlace => $files->folderOf($projectId));

            if ($listed->has($place)) {
                $files->tell($place, ProjectQuestion::changesOf($this->actorId, $this->paths));
            }
        }
    }
}
