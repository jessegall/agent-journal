<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests;

use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignmentFilters::class)]
final class AssignmentFiltersTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_work_of_a_request_is_found_for_the_agent_that_made_it_alone(): void
    {
        [$parent, $child] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $request = hash('sha256', 'request');

        $found = $agents->findAssignments(AssignmentFilters::ofRequest($parent->actorId, $request));

        $this->assertSame([$child->actorId], $found->pluck('childActorId')->all());
        $this->assertSame(hash('sha256', 'Read the routes.'), $found->firstOrFail()->inputDigest);

        $this->assertEmpty($agents->findAssignments(AssignmentFilters::ofRequest($child->actorId, $request)));
        $this->assertEmpty(
            $agents->findAssignments(AssignmentFilters::ofRequest($parent->actorId, hash('sha256', 'another'))),
        );
    }
}
