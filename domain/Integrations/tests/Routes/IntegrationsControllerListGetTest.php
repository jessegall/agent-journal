<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Support\Files\Enums\RootFolder;
use Domain\Integrations\Http\Pages\Integrations\IntegrationsPage;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the Integrations page.
 */
#[TestsRoute('GET', 'integrations.list')]
final class IntegrationsControllerListGetTest extends GuardedRouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
    }

    public function test_the_list_has_a_record_for_github_saying_whether_it_is_connected(): void
    {
        $journal = $this->journal->owner();

        $journal->get('integrations.list')->assertInertia(
            fn (AssertableInertia $page) => $page->component(IntegrationsPage::COMPONENT)
                ->where('layout.items.0.key', 'github')
                ->where('layout.items.0.line', 'Not connected')
                ->where('layout.selectedKey', null)
                ->where('github', null)
                ->etc(),
        );

        $journal->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner', 'octo-owner');

        $journal->get('integrations.list')->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.items.0.line', 'Connected as octo-owner')->etc(),
        );
    }

    public function test_the_projects_page_names_the_connected_github_login_and_where_to_connect(): void
    {
        $journal = $this->journal->owner();

        $journal->get('connections.projects')->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubAccount.isConnected', false)
                ->where('githubAccount.connectHref', route('integrations.list', absolute: false))
                ->where('githubAccount.tokenAddress', route('integrations.github-token', absolute: false))
                ->etc(),
        );

        $journal->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner', 'octo-owner');

        $journal->get('connections.projects')->assertInertia(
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
