<?php

declare(strict_types=1);

namespace Tests\Machinery\Listeners;

use App\Agents\Drivers\Contracts\AgentRuntimeContinuer;
use App\Agents\Drivers\DefaultDrivers;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\ConversationModeType;
use App\Events\Connections\HostProcessLost;
use App\Events\Sessions\AgentRuntimeStartProven;
use App\Events\Sessions\DriverRequestAccepted;
use App\Events\Sessions\DriverRequestApplied;
use App\Events\Sessions\SessionProcessRegistered;
use App\Events\Sessions\StartIdentityBound;
use App\Listeners\ContinueAgentForAcceptedWork;
use App\Listeners\OpenLostAgentProcess;
use App\Listeners\OpenStartOnRegistration;
use App\Listeners\OpenWhatAProvenStartRuns;
use App\Listeners\WakeWorkerForNextRequest;
use App\Listeners\WakeWorkerForReleasedDeliveries;
use App\Listeners\WakeWorkerForRequest;
use App\Models\Agents\AgentSession;
use App\Models\Hosts\HostProcess;
use App\Models\Sessions\SessionRequest;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\Values\StartPolicy;
use App\Support\ActorReference;
use App\Values\StartRequest;
use PhpOption\None;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Each listener that continues an agent runtime names the runtime of its own fact, and none for a fact of another kind.
 */
#[TestsMachinery(AgentRuntimeContinuer::class)]
final class AgentRuntimeContinuerTest extends TestCase
{
    use OpensLedgerRuntimes;
    use RefreshHookDatabase;

    public function test_each_listener_names_the_runtime_of_its_fact_and_none_for_another_fact(): void
    {
        // A journal-driven runtime, so the journal orders a process of it, as a terminal its owner runs has none.
        [, $opened] = $this->openRuntime(firstMessage: 'Start.', driverType: DriverType::ofJournalStart());
        $requestId = $opened->firstRequestId;
        $this->assertNotNull($requestId);
        $process = HostProcess::query()->where('agent_runtime_id', $opened->runtimeId)->firstOrFail();
        $start = $this->startRecordOf(AgentSession::query()->findOrFail($opened->sessionId));
        $facts = [
            ContinueAgentForAcceptedWork::class => new DriverRequestAccepted($requestId),
            WakeWorkerForRequest::class => new DriverRequestAccepted($requestId),
            WakeWorkerForNextRequest::class => new DriverRequestApplied($requestId),
            OpenWhatAProvenStartRuns::class => new AgentRuntimeStartProven($opened->runtimeId),
            OpenLostAgentProcess::class => new HostProcessLost($process->id, $opened->runtimeId, null, 'lost'),
            OpenStartOnRegistration::class => new SessionProcessRegistered($start->id, $opened->sessionId),
            WakeWorkerForReleasedDeliveries::class => new StartIdentityBound($start->id, 'native'),
        ];
        $other = new AgentRuntimeStartProven($opened->runtimeId);

        foreach ($facts as $class => $fact) {
            $listener = $this->app->make($class);
            $this->assertInstanceOf(AgentRuntimeContinuer::class, $listener);
            $otherFact = $fact instanceof AgentRuntimeStartProven ? new DriverRequestApplied($requestId) : $other;
            $this->assertSame(
                [$opened->runtimeId, null],
                [$listener->runtimeOf($fact), $listener->runtimeOf($otherFact)],
                $class,
            );
        }
    }

    /**
     * The start record of the session, as a start keeps it, whose identity a bound start names.
     */
    private function startRecordOf(AgentSession $session): SessionRequest
    {
        $request = new StartRequest(
            TestSelections::requestId(),
            $session->agent_id,
            TestSelections::of(DefaultDrivers::CODEX),
            StartOriginType::MainStart,
            null,
            null,
            ConversationModeType::New,
            null,
            StartPolicy::withoutProfile(TestSelections::onHost()),
            driverType: DriverType::Headless,
        );
        $record = SessionRequest::create(
            $request,
            TestSelections::pinOf($request),
            ActorReference::system(),
            None::create(),
        );
        $record->startedAs($session);

        return $record;
    }
}
