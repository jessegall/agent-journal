<?php

declare(strict_types=1);

namespace Domain\Code\Contracts;

use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectQuestion;

/**
 * What the address of the editor says: whose files it shows, and which folders and files are asked for.
 */
interface CodeRequest
{
    /**
     * The project whose files are shown; none for a chat whose agents work in none.
     *
     * @return Option<ProjectContract>
     */
    public function project(): Option;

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
}
