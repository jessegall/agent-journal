<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Integrations\Mcp\Tools\IndexIntegrationsTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexIntegrationsTool::class)]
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

    public function test_each_account_of_a_service_is_named(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $first = $this->connectedAccount($actor);
        $second = $this->namedAccount($actor, 'Build checker', 'a-second-fake-token');

        JournalServer::tool(IndexIntegrationsTool::class, [])
            ->assertSee("\"account\":\"{$first->id}\"")
            ->assertSee("\"account\":\"{$second->id}\"")
            ->assertSee('Build checker');
    }

    public function test_an_argument_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(IndexIntegrationsTool::class, ['url' => 'https://example.com'])
            ->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'url'])]);
    }
}
