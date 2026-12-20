<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;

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

    public function test_the_driver_is_one_of_the_keys_every_driver_declares(): void
    {
        $offered = $this->app->make(CreateAgentTool::class)->toArray()['inputSchema']['properties']['driver']['enum'];
        $drivers = $this->app->make(AccountProviderRegistry::class)->drivers();

        $keys = array_map(
            static fn (string $driver): string => $driver::key(),
            $drivers,
        );

        sort($offered);
        sort($keys);

        $this->assertSame($keys, $offered);
    }
}
