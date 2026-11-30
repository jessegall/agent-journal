<?php

declare(strict_types=1);

namespace App\Http\Components\Layout\Contracts;

use App\Http\Components\Component\Component;
use App\Values\ProjectOwner;

/**
 * The label of a list row that names the project the row belongs to.
 */
interface ProjectRowLabel
{
    /**
     * The label parts that name the project owning a row.
     *
     * @return list<Component>
     */
    public function partsFor(ProjectOwner $owner): array;

    /**
     * The words a row shows for the record's project: Global, the project's label under All projects, else none.
     */
    public function labelFor(ProjectOwner $owner): string|null;
}
