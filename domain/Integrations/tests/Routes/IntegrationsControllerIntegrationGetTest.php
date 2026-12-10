<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Integrations\Http\Pages\Integrations\IntegrationsPage;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens GitHub on the Integrations page: its connection and, while connected, its repositories.
 */
#[TestsRoute('GET', 'integrations.integration')]
final class IntegrationsControllerIntegrationGetTest extends GuardedRouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
    }

    public function test_the_page_offers_to_connect_github_until_an_account_is_connected(): void
    {
        $journal = $this->journal->owner();

        $journal->get('integrations.integration', ['integration' => 'github'])->assertInertia(
            fn (AssertableInertia $page) => $page->component(IntegrationsPage::COMPONENT)->where('github', null)->etc(),
        );

        $journal->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner', 'octo-owner');

        $journal->get('integrations.integration', ['integration' => 'github'])->assertInertia(
            fn (AssertableInertia $page) => $page->where('github.login', 'octo-owner')->has('github.source')->where('selectedKey', 'github')->etc(),
        );
    }

    public function test_the_connected_account_lists_the_repositories_it_reads_after_the_page_shows(): void
    {
        $journal = $this->journal->owner();
        $journal->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner', 'octo-owner');
        $listed = (string) file_get_contents(dirname(__DIR__).'/Fixtures/Github/repositories.json');
        Http::fake(['api.github.com/user/repos*' => Http::response($listed, 200, ['Content-Type' => 'application/json'])]);

        $journal->get('integrations.integration', ['integration' => 'github', 'q' => 'octo-owner/'])->assertInertia(
            fn (AssertableInertia $page) => $page->missing('repositories')->loadDeferredProps(
                fn (AssertableInertia $deferred) => $deferred
                    ->has('repositories.repositories', 2)
                    ->where('repositories.repositories.0.fullName', 'octo-owner/shop')
                    ->where('repositories.repositories.0.isPrivate', true)
                    ->where('repositories.hasNextPage', false),
            ),
        );
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.IntegrationFixtureBuilder::TOKEN));
    }

    public function test_the_repositories_load_in_a_separate_deferred_group(): void
    {
        $journal = $this->journal->owner();
        $journal->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner', 'octo-owner');
        $listed = (string) file_get_contents(dirname(__DIR__).'/Fixtures/Github/repositories.json');
        Http::fake(['api.github.com/user/repos*' => Http::response($listed, 200, ['Content-Type' => 'application/json'])]);

        $journal->get('integrations.integration', ['integration' => 'github', 'q' => 'octo-owner/'])->assertInertia(
            fn (AssertableInertia $page) => $page->missing('repositories')->loadDeferredProps(
                'repositories',
                fn (AssertableInertia $deferred) => $deferred->has('repositories.repositories', 2),
            ),
        );
        $this->assertCount(1, Http::recorded(
            fn (Request $request) => str_starts_with($request->url(), 'https://api.github.com/'),
        ));
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->parameters(['integration' => 'github'])->hiddenFrom('Member');
    }
}
