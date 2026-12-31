<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests;

use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentStartFilters::class)]
final class AgentStartFiltersTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsStarts;

    public function test_only_the_starts_that_wait_for_a_free_place_are_found(): void
    {
        $user = $this->actor();
        $waiting = $this->agentStartingAt(StartStep::WaitForPlace, $user);
        $starting = $this->agentStartingAt(StartStep::MakeContainer, $user);

        $found = $this->domain(AgentsApi::class)->findAgentStarts(
            AgentStartFilters::forActors($waiting->actorId(), $starting->actorId())->waitsForPlace(),
        );

        $this->assertSame([$waiting->actorId()], $found->pluck('actorId')->values()->all());
    }
}
