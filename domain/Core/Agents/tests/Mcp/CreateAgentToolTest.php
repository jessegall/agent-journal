<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;

#[ToolTest(CreateAgentTool::class)]
final class CreateAgentToolTest extends EngineTestCase
{
    public function test_an_actor_becomes_an_agent(): void
    {
        $participant = $this->domain(ActorsApi::class)->create();

        JournalServer::tool(CreateAgentTool::class, [
            'participant' => $participant->id,
            'name' => 'Ada',
            'account' => $this->accountId(),
            'driver' => StreamJsonDriver::key(),
            'model' => 'haiku',
            'effort' => 'low',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', [
            'actor_id' => $participant->id,
            'name' => 'Ada',
        ]);
    }

    public function test_the_driver_is_one_of_the_keys_every_driver_declares(): void
    {
        $offered = $this->app->make(CreateAgentTool::class)->toArray()['inputSchema']['properties']['driver']['enum'];

        $keys = array_map(
            static fn (string $driver): string => $driver::key(),
            $this->app->make(AccountProviderRegistry::class)->drivers(),
        );

        sort($offered);
        sort($keys);

        $this->assertSame($keys, $offered);
    }
}
