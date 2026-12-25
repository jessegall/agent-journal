<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Drivers\Contracts\Driver;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Support\AgentFactWriter;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AgentFactWriter::class)]
final class AgentFactWriterTest extends EngineTestCase
{
    /**
     * @param  class-string<Driver>  $driver
     * @param  bool  $isNative
     * @param  bool  $worksInAgentContainer
     * @param  string  $place
     * @param  string  $way  empty for one that says nothing of it
     */
    #[TestWith([Claude\TerminalDriver::class, false, false, 'local', 'terminal'])]
    #[TestWith([Codex\TerminalDriver::class, false, false, 'local', 'terminal'])]
    #[TestWith([Claude\PrintDriver::class, false, false, 'local', ''])]
    #[TestWith([Codex\ExecDriver::class, false, false, 'local', ''])]
    #[TestWith([Claude\NativeDriver::class, true, false, 'local', 'native'])]
    #[TestWith([Codex\NativeDriver::class, true, false, 'local', 'native'])]
    #[TestWith([Claude\StreamJsonDriver::class, false, true, 'container', ''])]
    #[TestWith([Codex\AppServerDriver::class, false, true, 'container', ''])]
    #[TestWith([Claude\NativeDriver::class, true, true, 'container', 'native'])]
    #[TestWith([Codex\NativeDriver::class, true, true, 'container', 'native'])]
    public function test_an_agent_says_where_and_how_it_runs(
        string $driver,
        bool $isNative,
        bool $worksInAgentContainer,
        string $place,
        string $way,
    ): void {
        $agent = $this->createStub(AgentContract::class);
        $agent->method(PropertyHook::get('driver'))->willReturn($driver);
        $agent->method(PropertyHook::get('isNative'))->willReturn($isNative);
        $agent->method(PropertyHook::get('worksInAgentContainer'))->willReturn($worksInAgentContainer);

        $this->assertSame(__("agents.facts.{$place}"), AgentFactWriter::placeOf($agent));
        $this->assertSame($way === '' ? [] : [__("agents.facts.{$way}")], [...AgentFactWriter::wayOf($agent)]);
    }
}
