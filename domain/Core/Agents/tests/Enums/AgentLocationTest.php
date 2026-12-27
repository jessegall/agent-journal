<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Enums;

use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Enums\AgentLocation;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentLocation::class)]
final class AgentLocationTest extends EngineTestCase
{
    #[TestWith([false, AgentLocation::Machine])]
    #[TestWith([true, AgentLocation::Container])]
    public function test_an_agent_works_on_the_machine_or_in_a_container(bool $worksInContainer, AgentLocation $location): void
    {
        $agent = $this->createStub(AgentContract::class);
        $agent->method(PropertyHook::get('worksInAgentContainer'))->willReturn($worksInContainer);

        $found = AgentLocation::of($agent);

        $this->assertSame($location, $found);
        $this->assertSame($location->label(), $found->badge()->label);
    }
}
