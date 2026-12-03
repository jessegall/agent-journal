<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\Http\Controllers\IntegrationsController;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtures;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the Integrations page.
 */
#[TestsRoute('GET', 'integrations.list')]
final class ListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_offers_to_connect_github_until_an_account_is_connected(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('integrations.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(IntegrationsController::PAGE)->missing('github'),
        );

        $journal->fixtures(IntegrationFixtures::class)->githubAccount('Owner', 'octo-owner');

        $this->actingAs($journal->ownerUser())->get(route('integrations.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('github.login', 'octo-owner')->has('github.source'),
        );
    }

    public function test_the_connected_account_lists_the_repositories_it_reads_after_the_page_shows(): void
    {
        $journal = $this->journal->owner();
        $journal->fixtures(IntegrationFixtures::class)->githubAccount('Owner', 'octo-owner');
        $listed = (string) file_get_contents(dirname(__DIR__).'/Fixtures/Github/repos.json');
        Http::fake(['api.github.com/user/repos*' => Http::response($listed, 200, ['Content-Type' => 'application/json'])]);

        $this->actingAs($journal->ownerUser())->get(route('integrations.list', ['q' => 'octo-owner/']))->assertInertia(
            fn (AssertableInertia $page) => $page->missing('repositories')->loadDeferredProps(
                fn (AssertableInertia $deferred) => $deferred
                    ->has('repositories.repositories', 2)
                    ->where('repositories.repositories.0.fullName', 'octo-owner/shop')
                    ->where('repositories.repositories.0.isPrivate', true)
                    ->where('repositories.hasNextPage', false),
            ),
        );
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer '.IntegrationFixtures::TOKEN));
    }

    public function test_the_projects_page_names_the_connected_github_login_and_where_to_connect(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubAccount.isConnected', false)
                ->where('githubAccount.connectHref', route('integrations.list', absolute: false))
                ->where('githubAccount.tokenAddress', route('integrations.github-token', absolute: false))
                ->etc(),
        );

        $journal->fixtures(IntegrationFixtures::class)->githubAccount('Owner', 'octo-owner');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubAccount.login', 'octo-owner')
                ->missing('githubAccount.tokenAddress')
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
