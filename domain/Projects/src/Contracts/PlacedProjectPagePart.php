<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

/**
 * A part of the page of a project that shows records of other domains, and changes only with those.
 */
interface PlacedProjectPagePart extends ProjectPagePart
{
    /**
     * The broadcasts that change what the part shows of the project, each of a group at one record.
     *
     * @param  string  $projectId
     * @return list<string>
     */
    public function reloadEvents(string $projectId): array;
}
