<?php

declare(strict_types=1);

namespace Tests\Routes\Setups;

use App\Setups\Commands\ChooseSetupFolder\ChooseSetupFolderCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'setups.machine-folder')]
final class ChooseSetupFolderControllerMachineFolderPostTest extends GuardedRouteEntryTestCase
{
    public function test_a_path_the_search_did_not_find_is_refused(): void
    {
        $journal = $this->journal;
        $run = $journal->welcomeRunAt('machine-folder');
        $search = $journal->foundFolders('shop', ['/srv/shop']);
        $journal->recordCommands();

        $this->actingAs($journal->ownerUser())->post(route('setups.machine-folder', ['run' => $run->id]), [
            'revision' => 2,
            'id' => $search->id,
            'path' => '/another/shop',
        ])->assertSessionHasErrors('path');

        $journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $run = $journal->welcomeRunAt('machine-folder');
        $journal->user('Member');
        $path = '/srv/shop';
        $search = $journal->foundFolders('shop', [$path]);

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->id])
            ->payload(['revision' => 2, 'id' => $search->id, 'path' => $path])
            ->expects(ChooseSetupFolderCommand::class, ['runId' => $run->id, 'revision' => 2, 'path' => $path])
            ->hiddenFrom('Member');
    }
}
