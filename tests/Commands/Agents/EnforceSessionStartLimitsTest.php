<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\EnforceSessionStartLimits\EnforceSessionStartLimitsCommand;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\ConversationModeType;
use App\Models\Agents\AgentRuntime;
use App\Models\Profiles\ProfileRevisionHold;
use App\Models\Sessions\SessionPolicy;
use App\Models\Sessions\SessionRequest;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\SessionStartLimits;
use App\Sessions\StartHeartbeats;
use App\Sessions\Values\FrozenWorkspace;
use App\Sessions\Values\StartPolicy;
use App\Support\ActorReference;
use App\Support\RecordIdentity;
use App\Values\ModelSelection;
use App\Values\SelectedDriver;
use App\Values\StartRequest;
use PhpOption\None;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * The engine enforces a start's limits: a start past its wall budget is stopped while a younger one runs on, and a revision hold
 * stops the sessions of its revision and is reconciled once none runs.
 */
#[TimeLimit(seconds: 4, reason: 'It starts test agent sessions and opens their runtimes.')]
#[TestsCommand(EnforceSessionStartLimitsCommand::class)]
final class EnforceSessionStartLimitsTest extends TestCase
{
    use RefreshHookDatabase;

    private int $startCount = 0;

    public function test_a_start_past_its_wall_budget_is_stopped_and_a_younger_one_runs_on(): void
    {
        $this->travel(-7)->hours();
        $old = $this->runningStart();
        $this->travelBack();
        $young = $this->runningStart();

        $this->app->make(SessionStartLimits::class)->stopOverdue();

        $this->assertFalse(AgentRuntime::isRunningForSession($old->session->id));
        $this->assertTrue(AgentRuntime::isRunningForSession($young->session->id));
    }

    public function test_a_hold_stops_the_sessions_of_its_revision_and_is_reconciled_once_none_runs(): void
    {
        $start = $this->runningStart();
        $hold = ProfileRevisionHold::create($start->session->profile_key, $start->session->profile_revision);
        $limits = $this->app->make(SessionStartLimits::class);

        $limits->enforceRevisionHolds();

        $this->assertFalse(AgentRuntime::isRunningForSession($start->session->id));
        $this->assertTrue(ProfileRevisionHold::query()->whereKey($hold->id)->whereNull('reconciled_at')->exists());

        $this->app->make(StartHeartbeats::class)->markExited($start->session, 'exit 0');
        $limits->enforceRevisionHolds();

        $this->assertFalse(ProfileRevisionHold::query()->whereKey($hold->id)->whereNull('reconciled_at')->exists());
    }

    /**
     * A start for an owner's work, running in its runtime with the default budgets frozen with it.
     */
    private function runningStart(): TestStart
    {
        $start = $this->journal->signedStart('Test agent '.++$this->startCount, 'writing-helper');
        $start->openRuntime($this->app, $this->journal->enrolledHost()->hostId);
        $start->openStack($this->app);
        $request = new StartRequest(
            $start->session->start_request_id,
            $start->agent->id,
            SelectedDriver::resolve(
                'claude-code',
                ModelSelection::named('claude-opus-5-5'),
                null,
                null,
                null,
                $this->app->make(DriverCatalogue::class)
            ),
            StartOriginType::OwnerRequest,
            new RecordIdentity('helpers.helper-job', '01m7wgahp0n7766x1e1ta8ehew'),
            null,
            ConversationModeType::New,
            null,
            StartPolicy::withoutProfile(TestSelections::onHost()),
            driverType: DriverType::Headless,
        );
        SessionRequest::create(
            $request,
            TestSelections::pinOf($request),
            ActorReference::system(),
            None::create(),
        )->startedAs($start->session);
        SessionPolicy::create($start->session, FrozenWorkspace::ofAgent($start->agent), $request->policy);

        return $start;
    }
}
