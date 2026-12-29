<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentFilters::class)]
final class AgentFiltersTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_one_child_among_many_is_found_without_reading_the_others(): void
    {
        [$parent, $child] = $this->assignedFamily();

        $this->childOf($parent);
        $this->childOf($parent);

        $filters = AgentFilters::below($parent->actorId)->amongActors([$child->actorId, $parent->actorId]);
        $agents = $this->domain(AgentsApi::class);

        $this->assertSame([$child->actorId], $agents->findMany($filters)->pluck('actorId')->all());
        $this->assertCount(3, $agents->findMany(AgentFilters::below($parent->actorId)));
    }
}
