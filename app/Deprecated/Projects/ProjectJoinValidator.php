<?php

declare(strict_types=1);

namespace App\Deprecated\Projects;

use App\Deprecated\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Exceptions\CrossProjectEdge;

/**
 * The check before two records are joined, such as an agent and the record it is given: when both belong to a project
 * or to Global, they must be of one project or the other Global; a record no project owns joins any.
 *
 * @deprecated
 */
final readonly class ProjectJoinValidator implements ProjectJoinValidatorContract
{
    /**
     * @throws CrossProjectEdge
     */
    public function assertJoinable(object $joined, object $other): void
    {
        if ($this->areProjectOwned($joined, $other)) {
            $joined->assertSameProjectAs($other);
        }
    }

    /**
     * @phpstan-assert-if-true =\App\Projects\Contracts\ProjectOwned $joined
     * @phpstan-assert-if-true =\App\Projects\Contracts\ProjectOwned $other
     */
    private function areProjectOwned(object $joined, object $other): bool
    {
        return $joined instanceof ProjectOwned && $other instanceof ProjectOwned;
    }
}
