<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\LocalFolderSearch;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'connections.projects.folder-search.confirm')]
final class ConfirmLocalFolderControllerProjectsFolderSearchConfirmPostTest extends GuardedRouteEntryTestCase
{
    public function test_a_path_outside_the_results_does_not_bind(): void
    {
        $this->arrange($this->journal);
        $search = $this->app->make(LocalFolderSearch::class)->current();
        Queue::fake();
        $this->journal->recordCommands();

        $this->actingAs($this->journal->ownerUser())->post(route('connections.projects.folder-search.confirm'), [
            'id' => $search?->id,
            'path' => '/another/shop',
        ])->assertSessionHasErrors('path');

        $this->journal->assertNothingDispatched();
        Queue::assertNotPushed(ConnectFoundFolder::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        Queue::fake();
        $directory = 'storage/framework/testing/'.uniqid('search-');
        $this->app['config']->set('project-exports.folder_search_directory', $directory);
        $search = $this->app->make(LocalFolderSearch::class);
        $search->start('shop', '');
        $current = $search->current();
        $path = '/srv/shop';
        $this->app->make(Files::class)->write(
            FilePath::in(Place::Project, $directory.'/folder-search.result.json'),
            json_encode([
                'id' => $current?->id,
                'paths' => [$path],
                'failedRoots' => [],
                'shouldNarrow' => false,
            ], JSON_THROW_ON_ERROR),
        );

        return RouteCall::as(Caller::User)
            ->payload(['id' => $current?->id, 'path' => $path])
            ->expects(RequestProjectExportCommand::class, ['exportId' => 'shop', 'hostPath' => $path])
            ->hiddenFrom('Member');
    }
}
