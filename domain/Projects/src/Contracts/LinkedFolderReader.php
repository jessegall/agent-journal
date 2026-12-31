<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\LinkedFolderState;

/**
 * Reads the files of a folder on a machine that a project is linked to. A domain with a program there implements it and
 * lists its class in its extensions. Only jobs ask it.
 */
interface LinkedFolderReader
{
    /**
     * The answer of the program that reads the folder; none while none runs there.
     *
     * @param  LinkedFolder  $folder
     * @param  ProjectQuestion  $question
     * @return Option<ProjectAnswer>
     */
    public function ask(LinkedFolder $folder, ProjectQuestion $question): Option;

    /**
     * Has the machine of the folder start that program, and says whether it does.
     */
    public function start(LinkedFolder $folder): LinkedFolderState;

    /**
     * The key with which a started program connects, given once for each start to the machine of the linked folder it
     * was started for; none while no such start waits for one.
     *
     * @param  LinkedFolder  $linked  the folder of the machine that asks
     * @param  string  $folderKey  the key of the folder that is read there
     * @return Option<string>
     */
    public function takeKey(LinkedFolder $linked, string $folderKey): Option;

    /**
     * The copy the agent works in on a machine; none for an agent that works in no copy there.
     *
     * @param  string  $agentActorId
     * @return Option<LinkedFolder>
     */
    public function copyOf(string $agentActorId): Option;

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
