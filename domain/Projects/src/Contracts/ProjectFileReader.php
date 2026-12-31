<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use Domain\Projects;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads one folder or one file of a project or of a copy of it, wherever its files are. Only jobs ask it, as it waits for another machine or
 * a container.
 */
#[Bind(Projects\Support\ProjectFileReader::class)]
interface ProjectFileReader
{
    /**
     * The folder or the file, or why it is not given.
     */
    public function read(FilesPlace $place, ProjectQuestion $question): ProjectAnswer;

    /**
     * The project's own folder.
     */
    public function folderOf(string $projectId): FilesPlace;

    /**
     * The copy of the project the agent works in; none while it works in the project's own folder, or in none.
     *
     * @param  string  $projectId
     * @param  string  $agentActorId
     * @return Option<FilesPlace>
     */
    public function copyOf(string $projectId, string $agentActorId): Option;

    /**
     * Whether the journal has the program that reads files.
     */
    public function hasProgram(): bool;

    /**
     * The event groups after which the program may have arrived.
     *
     * @return list<class-string>
     */
    public function programSignals(): array;

    /**
     * Fetches the program again at once, as a person asked.
     */
    public function fetchProgramAgain(): void;
}
