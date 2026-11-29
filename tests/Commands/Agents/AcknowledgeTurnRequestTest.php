<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RequestTurn\RequestTurnCommand;
use App\Agents\Drivers\Commands\AcknowledgeTurnRequest\AcknowledgeTurnRequestCommand;
use App\Agents\Drivers\Commands\NotifyRuntimeActivity\NotifyRuntimeActivityCommand;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Models\Drivers\DriverRequest;
use App\Processes\Enums\RuntimeActivity;
use Carbon\CarbonImmutable;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A hook call of a session acknowledges the turn request the host claimed, inside the command as the running app requires of
 * every write: only the claimed turn request, and nothing from activity before the turn request was taken.
 */
#[TestsCommand(AcknowledgeTurnRequestCommand::class)]
final class AcknowledgeTurnRequestTest extends TestCase
{
    use CommitsHookRows;
    use OpensLedgerRuntimes;

    protected const array TABLES = [
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'hosts',
        'agent_runtimes',
        'driver_requests',
        'driver_turns',
        'accounts',
        'active_accounts',
        'session_processes',
        'links',
    ];

    public function test_session_activity_acknowledges_only_the_claimed_turn_request_and_a_later_one_stays_pending(): void
    {
        [$host, $opened] = $this->openRuntime();
        $this->journal->asSystem(
            new NotifyRuntimeActivityCommand(
                $host->hostId,
                $opened->runtimeId,
                RuntimeActivity::Running,
                PauseReason::None,
                1,
            ),
        );
        $this->asOwner(new RequestTurnCommand($this->agentIdOf($opened), $opened->sessionId, 'turn-request-1'));
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->asOwner(new RequestTurnCommand($this->agentIdOf($opened), $opened->sessionId, 'turn-request-2'));

        $this->journal->asSystem(new AcknowledgeTurnRequestCommand($opened->sessionId));

        $turnRequest = DriverRequest::query()->where('operation', DriverOperation::RequestTurn)->sole();
        $this->assertSame(
            [1, 2, RequestProgress::Accepted],
            [$turnRequest->turn_acknowledged, $turnRequest->turn_requested, $turnRequest->progress],
        );

        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->journal->asSystem(new AcknowledgeTurnRequestCommand($opened->sessionId));

        $turnRequest->refresh();
        $this->assertSame([2, RequestProgress::Applied], [$turnRequest->turn_acknowledged, $turnRequest->progress]);
        $this->assertNull($turnRequest->outcome);
    }

    public function test_activity_from_before_the_turn_request_was_taken_acknowledges_nothing(): void
    {
        [$host, $opened] = $this->openRuntime();
        $this->journal->asSystem(
            new NotifyRuntimeActivityCommand(
                $host->hostId,
                $opened->runtimeId,
                RuntimeActivity::Running,
                PauseReason::None,
                1,
            ),
        );
        $this->asOwner(new RequestTurnCommand($this->agentIdOf($opened), $opened->sessionId, 'turn-request-1'));
        $this->journal->claimRequestsOnHost($host->hostId, 10);

        $this->journal->useServerClockAt(CarbonImmutable::now()->subMinute());
        $this->journal->asSystem(new AcknowledgeTurnRequestCommand($opened->sessionId));

        $turnRequest = DriverRequest::query()->where('operation', DriverOperation::RequestTurn)->sole();
        $this->assertSame([0, RequestProgress::Staged], [$turnRequest->turn_acknowledged, $turnRequest->progress]);
    }

    public function test_a_turns_hooks_leave_its_turn_request_open_until_the_turn_ends(): void
    {
        [$host, $opened] = $this->openRuntime(driverType: DriverType::Headless);
        $this->asOwner(new RequestTurnCommand($this->agentIdOf($opened), $opened->sessionId, 'turn-request-1'));
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $before = DriverRequest::query()->where('operation', DriverOperation::RequestTurn)->sole()->progress;

        $this->journal->asSystem(new AcknowledgeTurnRequestCommand($opened->sessionId));

        $this->journal->assertResult(
            $before,
            DriverRequest::query()->where('operation', DriverOperation::RequestTurn)->sole()->progress,
        );
    }

    public function test_a_late_report_of_an_attempt_leaves_an_applied_turn_request_applied(): void
    {
        [$host, $opened] = $this->openRuntime();
        $this->journal->asSystem(
            new NotifyRuntimeActivityCommand($host->hostId, $opened->runtimeId, RuntimeActivity::Running, PauseReason::None, 1),
        );
        $this->asOwner(new RequestTurnCommand($this->agentIdOf($opened), $opened->sessionId, 'turn-request-1'));
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->journal->asSystem(new AcknowledgeTurnRequestCommand($opened->sessionId));
        $turnRequest = DriverRequest::query()->where('operation', DriverOperation::RequestTurn)->sole();
        $version = $turnRequest->row_version;

        $turnRequest->beginApplying($turnRequest->attempt_version + 1);

        $this->journal->assertResult(
            [RequestProgress::Applied, $version],
            [$turnRequest->refresh()->progress, $turnRequest->row_version],
        );
    }
}
