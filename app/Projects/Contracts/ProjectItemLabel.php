<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Dtos\ProjectOwner;

/**
 * The words a list row names its project by, as every list of the journal shows them.
 */
interface ProjectItemLabel
{
    /**
     * The words a row of this owner names its project by, or none where the list shows one project.
     */
    public function labelFor(ProjectOwner $owner): string|null;

    /**
     * The row's line led by the words that name its project, or the line alone where the list shows one project.
     */
    public function lineFor(ProjectOwner $owner, string $line): string;
}
