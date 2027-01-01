<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Enums;

use App\Drivers\Claude;
use App\Drivers\Codex;
use App\Engine\Drivers\Contracts\Driver;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Enums\DriverHost;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DriverHost::class)]
final class DriverHostTest extends EngineTestCase
{
    /**
     * @param  class-string<Driver>  $driver
     * @param  bool  $isNative
     * @param  list<DriverHost>  $hosts  empty for one that runs without either
     */
    #[TestWith([Claude\TerminalDriver::class, false, [DriverHost::Terminal]])]
    #[TestWith([Codex\TerminalDriver::class, false, [DriverHost::Terminal]])]
    #[TestWith([Claude\PrintDriver::class, false, []])]
    #[TestWith([Codex\ExecDriver::class, false, []])]
    #[TestWith([Claude\StreamJsonDriver::class, false, []])]
    #[TestWith([Codex\AppServerDriver::class, false, []])]
    #[TestWith([Claude\RelayDriver::class, false, [DriverHost::Headless]])]
    #[TestWith([Codex\RelayDriver::class, false, [DriverHost::Headless]])]
    #[TestWith([Claude\NativeDriver::class, true, [DriverHost::MainAgent]])]
    #[TestWith([Codex\NativeDriver::class, true, [DriverHost::MainAgent]])]
    public function test_an_agent_runs_in_its_main_agent_a_terminal_or_neither(
        string $driver,
        bool $isNative,
        array $hosts,
    ): void {
        $agent = $this->createStub(AgentContract::class);
        $agent->method(PropertyHook::get('driver'))->willReturn($driver);
        $agent->method(PropertyHook::get('isNative'))->willReturn($isNative);

        $this->assertSame($hosts, [...DriverHost::of($agent)]);
    }
}
