<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\DecideAgentDispatch\DecideAgentDispatchCommand;
use App\Agents\Enums\DispatchDecision;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner approves a helper a parent asked for on another project, with the digest of the request it was shown.
 */
#[TestsRoute('POST', 'agents.dispatch.approve')]
final class DispatchApprovePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $dispatch = strtolower((string) Str::ulid());
        $digest = str_repeat('a', 64);

        return RouteCall::as(Caller::User)
            ->parameters([
                'dispatch' => $dispatch,
            ])
            ->payload([
                'digest' => $digest,
            ])
            ->reply(DecideAgentDispatchCommand::class, null)
            ->expects(DecideAgentDispatchCommand::class, [
                'dispatchRequestId' => $dispatch,
                'digest' => $digest,
                'decision' => DispatchDecision::Approved,
            ]);
    }
}
