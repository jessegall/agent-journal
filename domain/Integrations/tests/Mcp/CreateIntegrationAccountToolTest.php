<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Integrations\Mcp\Tools\CreateIntegrationAccountTool;

#[ToolTest(CreateIntegrationAccountTool::class)]
final class CreateIntegrationAccountToolTest extends EngineTestCase
{
    public function test_an_account_is_created_and_its_connect_line_given(): void
    {
        $actor = $this->actor();

        JournalServer::tool(CreateIntegrationAccountTool::class, ['provider' => 'github'])
            ->assertHasNoErrors()
            ->assertSee('connectCommand');

        $this->assertDatabaseHas('integration_accounts', ['actor_id' => $actor->getKey(), 'status' => 'waiting']);
    }
}
