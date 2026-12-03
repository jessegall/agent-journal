<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Exceptions\CrossProjectEdge;

/**
 * The check before two records are joined, such as an agent and the record it is given: when both belong to a project
 * or to Global, they must be of one project or the other Global; a record no project owns joins any.
 */
final readonly class ProjectJoinValidator implements ProjectJoinValidatorContract
{
    /**
     * @throws CrossProjectEdge
     */
    public function assertJoinable(object $joined, object $other): void
    {
        if ($joined instanceof ProjectOwned && $other instanceof ProjectOwned) {
            $joined->assertSameProjectAs($other);
        }
    }
}
