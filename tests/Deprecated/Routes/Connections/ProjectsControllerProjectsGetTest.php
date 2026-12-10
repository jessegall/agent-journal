<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Projects\ProjectsPageLayout;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'connections.projects')]
final class ProjectsControllerProjectsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_the_folders_waiting_for_the_updater_and_its_refusal(): void
    {
        $journal = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])
            ->requestFolders(['orchard' => '/srv/orchard', 'books' => '/home/lee/books'])
            ->refuseRequestedFolders('books is no directory');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsPageLayout::COMPONENT)
                ->where('exportItems.0.id', 'orchard')
                ->where('exportItems.0.isBound', true)
                ->where('exportItems.1.id', 'books')
                ->where('exportItems.1.isBound', false)
                ->has('exportItems', 2)
                ->where('exportRefusal', 'books is no directory')
                ->etc(),
        );
    }

    public function test_a_connected_folder_is_named_for_its_project_and_another_for_its_path(): void
    {
        $journal = $this->journal->owner()->exportFolders(['clone-shop-2' => '/srv/clone-shop-2', 'notes' => '/srv/notes']);
        $journal->readyFolder('clone-shop-2', 'shop');

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsPageLayout::COMPONENT)
                ->where('exportItems.0.name', 'shop')
                ->where('exportItems.1.name', 'notes')
                ->etc(),
        );
    }

    public function test_the_page_sends_the_owners_open_folder_request_and_where_the_journal_runs(): void
    {
        $journal = $this->journal->owner();
        $attemptId = $journal->asOwner(new IssueProjectExportAttemptCommand('digest-1', 'shop'))->get()->id;

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsPageLayout::COMPONENT)
                ->where('exportAttempt.id', $attemptId)
                ->where('exportAttempt.status', 'waiting')
                ->where('exportAttempt.folderName', 'shop')
                ->missing('exportAttempt.codeDigest')
                ->where('installation.isHosted', false)
                ->etc(),
        )->assertViewHas(
            'page',
            fn (array $page) => $page['liveProps']['exportAttempt']['listeners'][0]['events']
                === [PageData::ExportAttempt->eventNameFor($attemptId)]
                && $page['liveProps']['exportAvailability']['listeners'][0]['events']
                === [PageData::Projects->eventName()],
        );
    }

    public function test_an_unrelated_partial_reads_neither_the_open_request_nor_its_availability(): void
    {
        $journal = $this->journal->owner();
        $journal->asOwner(new IssueProjectExportAttemptCommand('digest-1', 'shop'))->get();

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsPageLayout::COMPONENT)
                ->reloadOnly('exportRefusal', fn (AssertableInertia $reload) => $reload
                    ->missing('exportAttempt')
                    ->missing('exportAvailability')
                    ->etc())
                ->etc(),
        );
    }

    public function test_without_an_open_request_the_attempt_is_null_with_no_listener_and_availability_listens(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsPageLayout::COMPONENT)
                ->where('exportAttempt', null)
                ->where('exportAvailability', null)
                ->etc(),
        )->assertViewHas(
            'page',
            fn (array $page) => ! array_key_exists('exportAttempt', $page['liveProps'] ?? [])
                && $page['liveProps']['exportAvailability']['listeners'][0]['events']
                === [PageData::Projects->eventName()],
        );
    }

    public function test_the_availability_reads_only_the_id_of_the_open_request(): void
    {
        $journal = $this->journal->owner();
        $attemptId = $journal->asOwner(new IssueProjectExportAttemptCommand('digest-1', 'shop'))->get()->id;

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProjectsPageLayout::COMPONENT)
                ->reloadOnly('exportAvailability', fn (AssertableInertia $reload) => $reload
                    ->where('exportAvailability', $attemptId)
                    ->missing('exportAttempt')
                    ->etc())
                ->etc(),
        );
    }

    public function test_without_the_integrations_domain_github_is_not_connected_and_offers_nowhere_to_connect(): void
    {
        $journal = $this->journal->owner();

        $this->actingAs($journal->ownerUser())->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('githubAccount.isConnected', false)->missing('githubAccount.connectHref')->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member')->project('Docs')->project('Shop')->idleAgent('Reader', project: 'Shop');

        return RouteCall::as(Caller::User)
            ->query(['project' => $journal->projectCalled('Docs')->id])
            ->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
