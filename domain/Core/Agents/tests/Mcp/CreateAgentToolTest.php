<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\RelayDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateAgentTool::class)]
final class CreateAgentToolTest extends EngineTestCase
{
    public function test_an_agent_is_created_on_the_account(): void
    {
        JournalServer::tool(CreateAgentTool::class, [
            'name' => 'Ada',
            'account' => $this->accountId(),
            'driver' => StreamJsonDriver::key(),
            'model' => 'haiku',
            'effort' => 'low',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['name' => 'Ada']);
    }

    public function test_only_the_drivers_of_an_agent_in_a_container_are_offered(): void
    {
        $offered = $this->app->make(CreateAgentTool::class)->toArray()['inputSchema']['properties']['driver']['enum'];

        $this->assertEqualsCanonicalizing([
            StreamJsonDriver::key(),
            PrintDriver::key(),
            AppServerDriver::key(),
            ExecDriver::key(),
        ], $offered);
    }

    #[TestWith([RelayDriver::class])]
    #[TestWith([TerminalDriver::class])]
    /**
     * @param  class-string<Driver>  $driver
     */
    public function test_a_driver_only_a_terminal_starts_makes_no_agent_by_its_key_or_its_class(string $driver): void
    {
        $accountId = $this->accountId();

        foreach ([$driver::key(), $driver] as $given) {
            JournalServer::tool(CreateAgentTool::class, [
                'name' => 'Ada',
                'account' => $accountId,
                'driver' => $given,
                'model' => 'haiku',
                'effort' => 'low',
            ])->assertHasErrors([DriverStartRefused::notLaunchable()->getMessage()]);
        }

        $this->assertDatabaseCount('agents', 0);
    }
}
