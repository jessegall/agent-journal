<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\ChangeAgentModel\ChangeAgentModelCommand;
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
 * The owner changes the model of an agent's session from its menu above the composer.
 */
#[TestsRoute('POST', 'agents.model')]
final class AgentModelPostTest extends GuardedRouteEntryTestCase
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
                'model' => 'claude-sonnet-5-5',
            ])
            ->reply(ChangeAgentModelCommand::class, new DriverReceipt(
                $requestId,
                1,
                DriverOperation::ChangeModel,
                RequestProgress::Accepted,
                ExpectedTiming::ExpectedNow,
                null,
            ))
            ->expects(ChangeAgentModelCommand::class, [
                'agentId' => $start->agent->id,
                'sessionId' => $start->session->id,
                'idempotencyKey' => $requestId,
                'model' => 'claude-sonnet-5-5',
            ]);
    }
}
