<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockInstallation;
use Tests\TestCase;

/**
 * The updater's supervisor (.docker/updater/repair.sh) run for real against the mock Docker.
 */
#[OverTheWire]
final class RepairTest extends TestCase
{
    private const string WEB = 'web';

    /**
     * The role the recorded compose file labels the web service with.
     */
    private const string WEB_ROLE = 'Front door';

    private const string STEP = 'agent-images';

    private const string START_SERVICE = 'up -d --wait --wait-timeout 120 web';

    private const string RUN_STEP = 'up -d --force-recreate --no-deps agent-images';

    private MockInstallation $installation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installation = MockInstallation::contained();
        $this->installation->push(['README.md' => 'first']);
        $this->installation->update();
        $this->installation->docker->forgetCalls();
    }

    protected function tearDown(): void
    {
        $this->installation->remove();

        parent::tearDown();
    }

    public function test_an_installation_that_is_well_is_left_as_it_is(): void
    {
        $repair = $this->installation->repair();

        $this->assertSame(0, $repair->getExitCode(), $repair->getOutput().$repair->getErrorOutput());
        $this->assertFalse($this->installation->docker->wasRequested('up -d'));
        $this->assertCount(1, $this->installation->docker->callsHolding('config --format json'));
        $this->assertCount(1, $this->installation->docker->callsHolding('ps --all --format json'));
        $snapshot = json_decode($this->installation->faultsSnapshot(), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(1, $snapshot['version']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $snapshot['observedAt']);
        $this->assertSame(
            [
                [
                    'name' => 'agent-images', 'type' => 'step', 'state' => 'healthy',
                    'role' => null, 'health' => '', 'startedAt' => null, 'restarts' => 0,
                ],
                [
                    'name' => 'drivers', 'type' => 'service', 'state' => 'healthy',
                    'role' => null, 'health' => '', 'startedAt' => null, 'restarts' => 0,
                ],
                [
                    'name' => self::WEB, 'type' => 'service', 'state' => 'healthy',
                    'role' => self::WEB_ROLE, 'health' => 'healthy', 'startedAt' => '2026-12-03T11:52:16.549257395Z',
                    'restarts' => 0,
                ],
            ],
            $snapshot['services'],
        );
    }

    public function test_a_service_that_stopped_is_started_again(): void
    {
        $this->installation->containersAre([$this->web('exited', ''), $this->step(0)]);

        $this->installation->repair();

        $this->assertTrue($this->installation->docker->wasRequested(self::START_SERVICE));
        $this->assertSame(
            [
                'state' => 'failing',
                'code' => 'stopped',
                'attempts' => 0,
                'exhausted' => false,
                'detail' => ['exitStatus' => 0],
            ],
            $this->failing(self::WEB),
        );
    }

    public function test_a_service_that_was_never_started_is_published_as_missing(): void
    {
        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(0)]);

        $this->installation->repair();

        $this->assertSame(
            ['state' => 'failing', 'code' => 'missing', 'attempts' => 0, 'exhausted' => false, 'detail' => []],
            $this->failing('drivers'),
        );
    }

    public function test_a_stopped_drivers_supervisor_is_started_again(): void
    {
        $drivers = ['Service' => 'drivers', 'State' => 'exited', 'Health' => '', 'ExitCode' => 1];
        $this->installation->containersAre([$this->web('running', 'healthy'), $drivers, $this->step(0)]);

        $this->installation->repair();

        $this->assertTrue($this->installation->docker->wasRequested('up -d --wait --wait-timeout 120 drivers'));
    }

    public function test_an_unhealthy_service_is_started_again(): void
    {
        $this->installation->containersAre([$this->web('running', 'unhealthy'), $this->step(0), $this->drivers()]);

        $this->installation->repair();

        $this->assertTrue($this->installation->docker->wasRequested(self::START_SERVICE));
        $this->assertSame('unhealthy', $this->failing(self::WEB)['code']);
    }

    public function test_a_step_that_failed_runs_again_in_a_new_container(): void
    {
        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(1)]);

        $this->installation->repair();

        $this->assertTrue($this->installation->docker->wasRequested(self::RUN_STEP));
        $this->assertTrue($this->installation->docker->wasRequested('wait container-'.self::STEP));
    }

    public function test_a_fault_that_does_not_repair_is_tried_five_times_and_then_shown_with_its_reason(): void
    {
        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(1)]);
        $this->installation->endStepsWith(1);

        foreach (range(1, 6) as $round) {
            $this->installation->repair();
        }

        $this->assertCount(5, $this->installation->docker->callsHolding(self::RUN_STEP));
        $this->assertSame(
            [
                'state' => 'failing',
                'code' => 'failed-step',
                'attempts' => 5,
                'exhausted' => true,
                'detail' => ['exitStatus' => 1],
            ],
            $this->failing(self::STEP),
        );
    }

    public function test_a_failing_step_keeps_the_time_it_was_first_seen_through_its_tries(): void
    {
        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(1), $this->drivers()]);
        $this->installation->endStepsWith(1);

        $this->installation->repair();
        $first = $this->installation->faults()[self::STEP];
        $this->installation->repair();
        $second = $this->installation->faults()[self::STEP];

        $this->assertSame([1, 2], [$first['attempts'], $second['attempts']]);
        $this->assertSame($first['since'], $second['since']);
        $this->assertFalse($second['exhausted']);
    }

    public function test_a_fault_that_repairs_by_itself_is_forgotten_and_no_longer_shown(): void
    {
        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(1)]);
        $this->installation->endStepsWith(1);

        foreach (range(1, 5) as $round) {
            $this->installation->repair();
        }

        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(0), $this->drivers()]);
        $this->installation->repair();

        $this->assertSame('healthy', $this->installation->faults()[self::STEP]['state']);

        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(1), $this->drivers()]);
        $this->installation->repair();

        $this->assertSame([1, false], [
            $this->installation->faults()[self::STEP]['attempts'],
            $this->installation->faults()[self::STEP]['exhausted'],
        ]);
    }

    public function test_a_malformed_or_failed_probe_keeps_the_previous_snapshot(): void
    {
        $this->installation->repair();
        $previous = $this->installation->faultsSnapshot();

        $this->installation->containerListIs('{"Service": "web", "State": "sleeping"}');
        $malformed = $this->installation->repair();
        $this->installation->containerListIs('{"Service": "web", "State": "runn');
        $cut = $this->installation->repair();
        $this->installation->containersAre([$this->web('running', 'healthy'), $this->step(0), $this->drivers()]);
        $this->installation->docker->failCallsHolding('ps --all --format json');
        $failed = $this->installation->repair();

        $this->assertNotSame(0, $malformed->getExitCode());
        $this->assertNotSame(0, $cut->getExitCode());
        $this->assertNotSame(0, $failed->getExitCode());
        $this->assertSame($previous, $this->installation->faultsSnapshot());
    }

    /**
     * The published row of a failing service, without its name, type and first-seen time.
     *
     * @return array<string, mixed>
     */
    private function failing(string $service): array
    {
        $record = $this->installation->faults()[$service];
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $record['since']);
        // What the Services page shows beside a failure is proven by the healthy scenario; these compare the failure.
        unset($record['name'], $record['type'], $record['since'], $record['role'], $record['health'], $record['startedAt'], $record['restarts']);

        return $record;
    }

    /**
     * @return array{Service: string, State: string, Health: string, ExitCode: int}
     */
    private function drivers(): array
    {
        return ['Service' => 'drivers', 'State' => 'running', 'Health' => '', 'ExitCode' => 0];
    }

    /**
     * @return array{Service: string, State: string, Health: string, ExitCode: int}
     */
    private function web(string $state, string $health): array
    {
        return ['Service' => self::WEB, 'State' => $state, 'Health' => $health, 'ExitCode' => 0];
    }

    /**
     * @return array{Service: string, State: string, Health: string, ExitCode: int}
     */
    private function step(int $exitCode): array
    {
        return ['Service' => self::STEP, 'State' => 'exited', 'Health' => '', 'ExitCode' => $exitCode];
    }
}
