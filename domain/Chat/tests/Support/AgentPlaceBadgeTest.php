<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Core\Agents\Contracts\AgentContract;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AgentPlaceBadge::class)]
final class AgentPlaceBadgeTest extends EngineTestCase
{
    #[TestWith([false, 'local'])]
    #[TestWith([true, 'container'])]
    public function test_the_badge_says_where_an_agent_runs(bool $worksInAgentContainer, string $place): void
    {
        $agent = $this->createStub(AgentContract::class);
        $agent->method(PropertyHook::get('worksInAgentContainer'))->willReturn($worksInAgentContainer);

        $badge = AgentPlaceBadge::of($agent);

        $this->assertSame(__("agents.facts.{$place}"), $badge->label);
    }
}
