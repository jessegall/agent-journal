<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\ChangeAgentEffort\ChangeAgentEffortCommand;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\ExpectedTiming;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Values\DriverReceipt;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner changes the effort of an agent's session from its menu above the composer.
 */
#[TestsRoute('POST', 'agents.effort')]
final class AgentEffortPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $start = $journal->owner()->signedStart('Main');
        $requestId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters([
                'agent' => $start->agent->id,
            ])
            ->payload([
                'requestId' => $requestId,
                'sessionId' => $start->session->id,
                'effort' => 'high',
            ])
            ->reply(ChangeAgentEffortCommand::class, new DriverReceipt(
                $requestId,
                1,
                DriverOperation::ChangeEffort,
                RequestProgress::Accepted,
                ExpectedTiming::ExpectedNow,
                null,
            ))
            ->expects(ChangeAgentEffortCommand::class, [
                'agentId' => $start->agent->id,
                'sessionId' => $start->session->id,
                'idempotencyKey' => $requestId,
                'effort' => 'high',
            ]);
    }
}
