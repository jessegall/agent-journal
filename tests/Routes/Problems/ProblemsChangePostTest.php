<?php

declare(strict_types=1);

namespace Tests\Routes\Problems;

use App\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use App\Problems\Enums\ProblemBulkAction;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner's console action reaches ChangeProblem; a guest and another user are refused before the route, and a
 * row action without its version does not validate (story 'A guest guesses a problem action URL').
 */
#[TestsRoute('POST', 'problems.change')]
final class ProblemsChangePostTest extends GuardedRouteEntryTestCase
{
    public function test_a_row_action_without_its_version_does_not_validate(): void
    {
        $this->journal->owner();

        $payload = ['action' => 'ignore', 'id' => '01jproblem0000000000000001'];

        $this->journal->route('POST', 'problems.change', payload: $payload)->assertSessionHasErrors('version');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['action' => 'show-all'])
            ->expects(ChangeProblemCommand::class, ['change' => ProblemBulkAction::ShowAll])
            ->hiddenFrom('Member');
    }
}
