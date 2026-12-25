<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Data\StartRepositoryData;

/**
 * Says which repository a new chat opens for its agents when it starts in a project.
 */
interface StartRepositorySource
{
    /**
     * The repository of each of the projects, by the values of their choices; a project that opens none is left out.
     *
     * @param  list<string>  $projects
     * @param  Actor  $viewer
     * @return list<StartRepositoryData>
     */
    public function repositoriesOf(array $projects, Actor $viewer): array;
}
