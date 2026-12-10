<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Routes;

use Domain\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use Domain\Problems\Dtos\ProblemItemAction;
use Domain\Problems\Dtos\ProblemVersion;
use Domain\Problems\Enums\ProblemItemActionType;
use Domain\Problems\ProblemsDomain;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner ignores a problem at the version they saw.
 */
#[TestsRoute('POST', 'problems.change')]
final class ChangeProblemControllerChangePostTest extends GuardedRouteEntryTestCase
{
    /**
     * The domain this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ProblemsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $problemId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->payload(['action' => 'ignore', 'id' => $problemId, 'version' => 2])
            ->expects(ChangeProblemCommand::class, [
                'change' => new ProblemItemAction(ProblemItemActionType::Ignore, new ProblemVersion($problemId, 2)),
            ]);
    }
}
