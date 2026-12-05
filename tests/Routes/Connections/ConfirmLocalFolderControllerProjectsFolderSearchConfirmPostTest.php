<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Http\Projects\LocalFolderSearch;
use App\Projects\Commands\ChooseProjectFolder\ChooseProjectFolderCommand;
use App\Projects\Project\ConnectFoundFolder;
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
        $path = '/srv/shop';
        $search = $journal->foundFolders('shop', [$path]);

        return RouteCall::as(Caller::User)
            ->payload(['id' => $search->id, 'path' => $path])
            ->expects(ChooseProjectFolderCommand::class, ['path' => $path])
            ->hiddenFrom('Member');
    }
}
