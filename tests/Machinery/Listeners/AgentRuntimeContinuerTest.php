<?php

declare(strict_types=1);

namespace Tests\Machinery\Listeners;

use App\Agents\Drivers\Contracts\AgentRuntimeContinuer;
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
use App\Models\Hosts\HostProcess;
use App\Models\Sessions\SessionRequest;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Each listener that continues an agent runtime names the runtime of its own fact, and none for a fact of another kind.
 */
final class AgentRuntimeContinuerTest extends TestCase
{
    use OpensLedgerRuntimes;
    use RefreshHookDatabase;

    public function test_each_listener_names_the_runtime_of_its_fact_and_none_for_another_fact(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        $requestId = $opened->firstRequestId;
        $this->assertNotNull($requestId);
        $process = HostProcess::query()->where('agent_runtime_id', $opened->runtimeId)->firstOrFail();
        $start = SessionRequest::query()->where('session_id', $opened->sessionId)->firstOrFail();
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
}
