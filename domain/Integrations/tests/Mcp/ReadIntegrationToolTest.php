<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Mcp\Tools\ReadIntegrationTool;
use Domain\Integrations\Tests\Support\PlaysLimitedToken;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadIntegrationTool::class)]
final class ReadIntegrationToolTest extends EngineTestCase
{
    use PlaysLimitedToken;
    use SeedsIntegrations;

    public function test_an_approved_account_reads_the_list_marked_as_outside_text_and_filtered_by_its_words(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->connectedAccount($this->actor());

        JournalServer::tool(ReadIntegrationTool::class, [
            'operation' => 'github.repositories',
            'words' => 'NOTES',
        ])
            ->assertHasNoErrors()
            ->assertSee('"external":true')
            ->assertSee('octo-test/notes')
            ->assertDontSee(self::READABLE_REPOSITORY);
    }

    public function test_a_limited_token_reads_only_the_repositories_it_was_given(): void
    {
        $this->fakeSecrets();
        $this->fakeLimitedRepositories();
        $this->fakeGithub();

        $this->namedAccount($this->actor(), 'Limited', self::LIMITED_TOKEN);

        JournalServer::tool(ReadIntegrationTool::class, ['operation' => 'github.repositories'])
            ->assertHasNoErrors()
            ->assertSee(self::GIVEN_PRIVATE)
            ->assertSee(self::GIVEN_PUBLIC)
            ->assertDontSee(self::NOT_GIVEN);
    }

    public function test_reads_wait_for_approval_and_nothing_is_asked_of_the_service(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->accountAwaitingApproval($this->actor());

        Http::fake();

        JournalServer::tool(ReadIntegrationTool::class, ['operation' => 'github.repositories'])
            ->assertHasErrors([__('integrations.not_ready.approval_needed')]);

        Http::assertNothingSent();
    }

    public function test_an_unknown_read_or_an_extra_argument_is_refused_and_another_actors_account_is_not_used(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->connectedAccount($this->newActor());
        $this->actor();

        $sentToConnect = Http::recorded()->count();

        $argumentRefusal = __('integrations.prompts.read.argument', [
            'operations' => implode(', ', app(IntegrationRegistry::class)->github()->operations()),
            'limit' => 100,
        ]);

        JournalServer::tool(ReadIntegrationTool::class, ['operation' => 'github.delete'])
            ->assertHasErrors([$argumentRefusal]);

        JournalServer::tool(ReadIntegrationTool::class, [
            'operation' => 'github.repositories',
            'words' => str_repeat('a', 101),
        ])
            ->assertHasErrors([$argumentRefusal]);

        JournalServer::tool(ReadIntegrationTool::class, ['operation' => 'unknown.repositories'])
            ->assertHasErrors([__('integrations.account_refused.unavailable')]);

        JournalServer::tool(ReadIntegrationTool::class, [
            'operation' => 'github.repositories',
            'url' => 'https://example.com',
        ])
            ->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'url'])]);

        JournalServer::tool(ReadIntegrationTool::class, ['operation' => 'github.repositories'])
            ->assertHasErrors([__('integrations.not_ready.missing', ['provider' => 'GitHub'])]);

        $this->assertCount($sentToConnect, Http::recorded());
    }
}
