<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Contracts\Driver;
use Domain\Chat\Support\AgentPlaceBadge;
use Domain\Core\Agents\Contracts\AgentContract;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AgentPlaceBadge::class)]
final class AgentPlaceBadgeTest extends EngineTestCase
{
    /**
     * @param  class-string<Driver>  $driver
     * @param  bool  $isLocal
     */
    #[TestWith([TerminalDriver::class, true])]
    #[TestWith([AppServerDriver::class, false])]
    public function test_an_agent_on_the_users_computer_is_marked_and_one_in_a_container_is_not(
        string $driver,
        bool $isLocal,
    ): void {
        $agent = $this->createStub(AgentContract::class);
        $agent->method(PropertyHook::get('driver'))->willReturn($driver);

        $this->assertSame($isLocal, AgentPlaceBadge::of($agent)->isDefined());
    }
}
