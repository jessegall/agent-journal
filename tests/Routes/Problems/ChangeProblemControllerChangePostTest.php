<?php

declare(strict_types=1);

namespace Tests\Routes\Problems;

use App\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use App\Problems\Dtos\ProblemRowAction;
use App\Problems\Dtos\ProblemVersion;
use App\Problems\Enums\ProblemRowActionType;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner ignores a problem at the version they saw.
 */
#[TestsRoute('POST', 'problems.change')]
final class ChangeProblemControllerChangePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $problemId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->payload(['action' => 'ignore', 'id' => $problemId, 'version' => 2])
            ->expects(ChangeProblemCommand::class, [
                'change' => new ProblemRowAction(ProblemRowActionType::Ignore, new ProblemVersion($problemId, 2)),
            ]);
    }
}
