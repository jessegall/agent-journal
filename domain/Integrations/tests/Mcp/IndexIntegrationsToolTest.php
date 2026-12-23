<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Integrations\Mcp\Tools\IndexIntegrationsTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexIntegrationsTool::class)]
final class IndexIntegrationsToolTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_each_service_shows_how_far_the_agents_own_account_is_and_its_reads(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();

        JournalServer::tool(IndexIntegrationsTool::class, [])
            ->assertHasNoErrors()
            ->assertSee('"state":"missing"')
            ->assertSee('github.repositories');

        $account = $this->connectedAccount($actor);

        JournalServer::tool(IndexIntegrationsTool::class, [])
            ->assertSee('"state":"ready"')
            ->assertSee("\"account\":\"{$account->id}\"");
    }

    public function test_an_argument_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(IndexIntegrationsTool::class, ['url' => 'https://example.com'])
            ->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'url'])]);
    }
}
