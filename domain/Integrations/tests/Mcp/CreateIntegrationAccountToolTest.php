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
    public function test_an_account_is_created_and_the_agent_gets_its_public_link_but_never_its_code(): void
    {
        $actor = $this->actor();
        $address = rtrim((string) config('app.url'), '/').'/integrations/';

        JournalServer::tool(CreateIntegrationAccountTool::class, ['provider' => 'github'])
            ->assertHasNoErrors()
            ->assertSee($address)
            ->assertSee('recipient')
            ->assertDontSee('curl')
            ->assertDontSee('/integrations/github/');

        $this->assertDatabaseHas('integration_accounts', [
            'actor_id' => $actor->actorId(),
            'status' => 'waiting',
        ]);
    }
}
