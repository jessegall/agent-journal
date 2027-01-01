<?php

declare(strict_types=1);

namespace Domain\Code\Contracts;

use App\Engine\Options\Option;
use Domain\Code\Data\CodeSearchData;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectQuestion;

/**
 * What the address of the editor says: whose files it shows, and which folders, files and search are asked for.
 */
interface CodeRequest
{
    /**
     * The most folders one request asks for.
     */
    public const int MOST_FOLDERS = 50;

    /**
     * The most files one request asks for, as each can be a picture of 2 MB that is kept for a moment.
     */
    public const int MOST_FILES = 10;

    /**
     * The project whose files are shown; none for a chat whose agents work in none.
     *
     * @return Option<ProjectContract>
     */
    public function project(): Option;

    /**
     * The file the address names; none for the editor without one.
     *
     * @return Option<string>
     */
    public function openPath(): Option;

    /**
     * The chat the editor was opened from; none when it was opened from a project.
     *
     * @return Option<string>
     */
    public function openedFromChat(): Option;

    /**
     * Where the files that are shown stand: the project's own folder, or a copy of it.
     *
     * @return Option<FilesPlace>
     */
    public function filesPlace(): Option;

    /**
     * The folders and files that are asked for.
     *
     * @return list<ProjectQuestion>
     */
    public function questions(): array;

    /**
     * The name the editor gave this read, which comes back with its answers.
     *
     * @return Option<string>
     */
    public function readName(): Option;

    /**
     * Whether a person asks to fetch the program that reads the files again.
     */
    public function fetchesProgramAgain(): bool;

    /**
     * The search for files by name that is asked for; none while nobody types one.
     *
     * @return Option<CodeSearchData>
     */
    public function search(): Option;

    /**
     * Whether a person gave their search up.
     */
    public function givesUpSearch(): bool;

    /**
     * The questions whose answers may be fetched because they were too big to send.
     *
     * @return list<ProjectQuestion>
     */
    public function keptQuestions(): array;
}
