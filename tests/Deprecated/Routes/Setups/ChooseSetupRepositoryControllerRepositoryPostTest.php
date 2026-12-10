<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Setups;

use App\Deprecated\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'setups.repository')]
final class ChooseSetupRepositoryControllerRepositoryPostTest extends GuardedRouteEntryTestCase
{
    public function test_a_repository_name_that_is_no_owner_and_name_is_refused(): void
    {
        $journal = $this->journal;
        $run = $journal->welcomeRunAtRepository();
        $journal->recordCommands();

        $this->actingAs($journal->ownerUser())->post(route('setups.repository', ['run' => $run->id]), [
            'revision' => 3,
            'repositoryId' => '9000',
            'fullName' => 'shop',
        ])->assertSessionHasErrors('fullName');

        $journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $run = $journal->welcomeRunAtRepository();
        $journal->user('Member');
        $expected = ['runId' => $run->id, 'revision' => 3, 'repositoryId' => '9000', 'fullName' => 'octo-owner/shop'];

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->id])
            ->payload(['revision' => 3, 'repositoryId' => '9000', 'fullName' => 'octo-owner/shop'])
            ->expects(ChooseSetupRepositoryCommand::class, $expected)
            ->hiddenFrom('Member');
    }
}
