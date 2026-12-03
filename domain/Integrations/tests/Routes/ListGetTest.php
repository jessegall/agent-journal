<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\Http\Controllers\IntegrationsController;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtures;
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

    public function test_the_projects_page_names_the_connected_github_login_and_where_to_connect(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubAccount.isConnected', false)
                ->where('githubAccount.connectHref', route('integrations.list', absolute: false))
                ->etc(),
        );

        $journal->fixtures(IntegrationFixtures::class)->githubAccount('Owner', 'octo-owner');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubAccount.login', 'octo-owner')->etc(),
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
