<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;

/**
 * Records of another part of the journal that belong to a project, such as its tasks, and that stay when it is deleted.
 */
interface ProjectRecords
{
    /**
     * The name of the choice to leave the records without a project.
     */
    public const string NO_PROJECT = 'none';

    /**
     * What a user who deletes the project has to choose, such as where its 3 unfinished tasks go; none when nothing is
     * left to choose.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    public function questionFor(string $projectId): Option;

    /**
     * Takes the records out of the project before it is deleted; refused when somebody has to say first where they go.
     *
     * @param  string  $projectId
     * @param  Option<string>  $destination  the project they go to, or NO_PROJECT; none when nobody said
     * @param  Actor  $actor
     */
    public function leave(string $projectId, Option $destination, Actor $actor): void;
}
