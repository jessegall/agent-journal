<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Subjects;

use App\Projects\Dtos\ProjectOwner;
use App\Support\Eloquent\JournalBuilder;

/**
 * A subject resolver whose records belong to a project or to Global: it keeps those of one owner with the model's
 * own predicate, and reads Global as Global, never as every project.
 */
interface ProjectSubject
{
    /**
     * @param  JournalBuilder<*>  $query
     */
    public static function restrictToProject(JournalBuilder $query, ProjectOwner $owner): void;
}
