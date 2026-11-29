<?php

declare(strict_types=1);

namespace Tests\Commands\Hosts;

use App\Hosts\Commands\MarkSilentHosts\MarkSilentHostsCommand;
use App\Hosts\Commands\NotifyHostHeartbeat\NotifyHostHeartbeatCommand;
use App\Models\Projects\Host;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A host whose heartbeat has been silent for 90 seconds fails for host control, one that sent a heartbeat lately does not, and the
 * sweep never writes link evidence, so a sleeping host is no console problem.
 */
#[TestsCommand(MarkSilentHostsCommand::class)]
final class MarkSilentHostsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_host_silent_for_90_seconds_is_shown_failing(): void
    {
        $start = CarbonImmutable::parse('2026-11-26 10:00:00');
        $this->journal->travelTo($start)->useServerClockAt($start)->enrollHost('Mac', [base_path()]);
        $this->journal->asSystem(new NotifyHostHeartbeatCommand($this->journal->hostCalled('Mac')->hostId, [], null));
        $this->journal->asSystem(new MarkSilentHostsCommand());
        $failingAtOnce = Host::query()->findOrFail($this->journal->hostCalled('Mac')->hostId)->failing_since;

        $later = CarbonImmutable::parse('2026-11-26 10:03:00');
        $this->journal->travelTo($later)->useServerClockAt($later);
        $this->journal->asSystem(new MarkSilentHostsCommand());

        $this->journal->assertResult(
            [null, '10:01:30'],
            [
                $failingAtOnce,
                Host::query()->findOrFail($this->journal->hostCalled('Mac')->hostId)->failing_since?->format('H:i:s'),
            ],
        );
    }

    public function test_a_heartbeat_sweep_fails_the_host_for_control_but_keeps_no_link_evidence(): void
    {
        $start = CarbonImmutable::parse('2026-11-26 10:00:00');
        $this->journal->travelTo($start)->useServerClockAt($start)->enrollHost('Mac', [base_path()]);
        $hostId = $this->journal->hostCalled('Mac')->hostId;
        $this->journal->asSystem(new NotifyHostHeartbeatCommand($hostId, [], null));

        $later = CarbonImmutable::parse('2026-11-26 10:03:00');
        $this->journal->travelTo($later)->useServerClockAt($later);
        $this->journal->asSystem(new MarkSilentHostsCommand());

        $host = Host::query()->findOrFail($hostId);
        $this->journal->assertResult(
            ['10:01:30', null, false],
            [$host->failing_since?->format('H:i:s'), $host->link_failure, $host->hasLinkFailureBefore($later)],
        );
    }
}
