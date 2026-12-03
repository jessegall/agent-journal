<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'connections.projects.folder-search')]
final class LocalFolderSearchControllerProjectsFolderSearchPostTest extends GuardedRouteEntryTestCase
{
    public function test_the_projects_page_reads_the_requested_folder_search(): void
    {
        $this->arrange($this->journal);
        $owner = $this->journal->ownerUser();

        $this->actingAs($owner)->post(route('connections.projects.folder-search'), ['name' => 'shop'])
            ->assertRedirect();

        $this->actingAs($owner)->get(route('connections.projects'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('folderSearch.name', 'shop')
                ->where('folderSearch.status', 'searching')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $this->app['config']->set('project-exports.folder_search_directory', 'storage/framework/testing/'.uniqid('search-'));

        return RouteCall::as(Caller::User)->payload(['name' => 'shop'])->hiddenFrom('Member');
    }
}
