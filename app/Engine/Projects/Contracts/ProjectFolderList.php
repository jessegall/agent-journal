<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

/**
 * Where the projects of a domain stand, so the pages can show a path in one from the root of its project.
 */
interface ProjectFolderList
{
    /**
     * The whole path of each folder, on a user's machine or in an agent's container; a * stands for any one name.
     *
     * @return list<string>
     */
    public function folders(): array;
}
