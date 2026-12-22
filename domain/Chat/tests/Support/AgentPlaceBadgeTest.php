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
    #[TestWith([false, true])]
    #[TestWith([true, false])]
    public function test_an_agent_on_the_users_computer_is_marked_and_one_in_a_container_is_not(
        bool $worksInAgentContainer,
        bool $isLocal,
    ): void {
        $agent = $this->createStub(AgentContract::class);
        $agent->method(PropertyHook::get('worksInAgentContainer'))->willReturn($worksInAgentContainer);

        $this->assertSame($isLocal, AgentPlaceBadge::of($agent)->isDefined());
    }
}
