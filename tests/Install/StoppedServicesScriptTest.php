<?php

declare(strict_types=1);

namespace Tests\Install;

use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The watch over the services of the journal, run for real in a shell over service reports, with a stand-in for Docker
 * that notes what it is asked to start.
 */
#[TestSubject('scripts/lib/stopped-services.sh')]
final class StoppedServicesScriptTest extends EngineTestCase
{
    private const string UP = 'compose up -d --no-deps --no-recreate agent-docker';

    private const int NOW = 1_800_000_000;

    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::missing();

        $this->docker->addExecutable('docker', <<<'SH'
            #!/bin/sh
            echo "$*" >> "$HOME/calls"
            case "$*" in
                'compose config --services') cat "$HOME/config" ;;
                'compose ps --all --quiet') echo 1a2b ;;
                'inspect '*) cat "$HOME/inspect" ;;
                *--no-recreate*) [ ! -e "$HOME/stuck" ] ;;
            esac

            SH);

        file_put_contents("{$this->docker->home}/config", "app\nagent-docker\n");

        mkdir("{$this->docker->home}/journal/.update", 0777, true);
        mkdir("{$this->docker->home}/journal/reports");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker->stop();

        parent::tearDown();
    }

    #[TestWith(['memory', '-'], 'ran out of memory')]
    #[TestWith(['-', 'failed'], 'a start that failed')]
    public function test_a_service_docker_gave_up_on_is_started_in_its_second_report(string $memory, string $failed): void
    {
        $this->report(self::line('agent-docker', 'exited', 137, $memory, $failed));

        $this->watch(self::NOW);

        $this->assertNotContains(self::UP, $this->calls());

        $this->watch(self::NOW + 10);

        $this->assertContains(self::UP, $this->calls());
        $this->assertStringStartsWith("agent-docker\tdown\t", $this->stoppedReport());
    }

    public function test_a_service_that_cannot_start_as_it_is_gets_a_new_container(): void
    {
        touch("{$this->docker->home}/stuck");

        $this->report(self::line('agent-docker', 'exited', 128, '-', 'failed'));

        $this->watch(self::NOW);
        $this->watch(self::NOW + 10);

        $this->assertContains(self::UP, $this->calls());
        $this->assertContains('compose up -d --no-deps agent-docker', $this->calls());
    }

    #[TestWith(['exited'], 'stopped by hand')]
    #[TestWith(['restarting'], 'restarted by Docker itself')]
    public function test_a_service_stopped_by_hand_or_still_restarted_by_docker_is_left_alone(string $state): void
    {
        file_put_contents("{$this->docker->home}/config", "app\nqueue\nagent-docker\n");

        $this->report(self::line('queue', $state, 137, '-', '-').self::line('agent-docker', 'running', 0, '-', '-'));

        $this->watch(self::NOW);
        $this->watch(self::NOW + 10);
        $this->watch(self::NOW + 20);

        $this->assertNotContains('compose up -d --no-deps --no-recreate queue', $this->calls());
        $this->assertNotContains(self::UP, $this->calls());
    }

    #[TestWith(['exited'], 'stopped by hand')]
    #[TestWith(['created'], 'made and never started')]
    public function test_the_docker_of_agents_is_started_however_it_came_to_stand_still(string $state): void
    {
        $this->report(self::line('app', 'running', 0, '-', '-').self::line('agent-docker', $state, 0, '-', '-'));

        $this->watch(self::NOW);
        $this->watch(self::NOW + 10);

        $this->assertContains(self::UP, $this->calls());
        $this->assertStringStartsWith("agent-docker\tdown\t", $this->stoppedReport());
    }

    public function test_a_docker_of_agents_that_was_never_made_is_started_and_named(): void
    {
        $this->report(self::line('app', 'running', 0, '-', '-'));

        $this->watch(self::NOW);
        $this->watch(self::NOW + 10);

        $this->assertContains(self::UP, $this->calls());
        $this->assertStringStartsWith("agent-docker\tdown\t", $this->stoppedReport());
    }

    public function test_a_service_the_compose_file_does_not_have_on_is_left_alone(): void
    {
        $this->report(self::line('machine-connect', 'exited', 1, '-', 'failed')
            .self::line('agent-docker', 'running', 0, '-', '-'));

        $this->watch(self::NOW);
        $this->watch(self::NOW + 10);

        $this->assertNotContains('compose up -d --no-deps --no-recreate machine-connect', $this->calls());
        $this->assertSame('', $this->stoppedReport());
    }

    public function test_nothing_is_done_while_an_update_holds_the_services(): void
    {
        mkdir("{$this->docker->home}/journal/.update/lock");

        file_put_contents("{$this->docker->home}/journal/.update/lock/pid", (string) getmypid());

        $this->report(self::line('agent-docker', 'exited', 137, 'memory', '-'));

        $this->watch(self::NOW);
        $this->watch(self::NOW + 10);

        $this->assertSame([], $this->calls());
    }

    public function test_after_three_starts_the_service_stays_down_also_once_the_window_is_over(): void
    {
        $this->report(self::line('agent-docker', 'exited', 137, 'memory', '-'));

        foreach (range(0, 12) as $round) {
            $this->watch(self::NOW + $round * 10);
        }

        $this->watch(self::NOW + 2000);
        $this->watch(self::NOW + 2010);

        $this->assertCount(3, array_keys($this->calls(), self::UP, true));
        $this->assertSame("agent-docker\tgave-up\tmemory\t137\t".self::NOW."\n", $this->stoppedReport());
    }

    public function test_a_service_that_runs_again_is_reported_back_until_the_window_is_over(): void
    {
        $this->report(self::line('agent-docker', 'exited', 1, '-', 'failed'));

        $this->watch(self::NOW);
        $this->watch(self::NOW + 10);

        $this->report(self::line('agent-docker', 'running', 0, '-', '-'));
        $this->watch(self::NOW + 20);

        $back = $this->stoppedReport();

        $this->watch(self::NOW + 700);

        $this->assertSame("agent-docker\tback\texit\t1\t".self::NOW."\n", $back);
        $this->assertSame('', $this->stoppedReport());
    }

    public function test_in_a_cluster_a_stopped_pod_is_reported_and_never_started(): void
    {
        $this->report(self::line('app', 'exited', 137, 'memory', 'failed'));

        $this->watch(self::NOW, 'report');
        $this->watch(self::NOW + 60, 'report');

        $this->assertSame([], $this->calls());

        $down = $this->stoppedReport();

        $this->watch(self::NOW + 700, 'report');

        $this->assertStringStartsWith("app\tdown\tmemory\t137\t", $down);
        $this->assertStringStartsWith("app\tgave-up\tmemory\t137\t", $this->stoppedReport());
    }

    public function test_in_a_cluster_a_pod_that_waits_for_a_full_disk_is_reported_with_that_reason(): void
    {
        $this->report("postgres-0.postgres\tpostgres\t1\texited\t\t\t0\t0\tdisk\tfailed\n");

        $this->watch(self::NOW, 'report');
        $this->watch(self::NOW + 60, 'report');

        $this->assertSame("postgres\tdown\tdisk\t0\t".self::NOW."\n", $this->stoppedReport());
    }

    public function test_a_round_in_which_every_service_runs_starts_no_program(): void
    {
        $this->report(self::line('app', 'running', 0, '-', '-').self::line('agent-docker', 'running', 0, '-', '-'));

        $run = $this->watch(self::NOW, 'start', 'PATH=/nowhere');

        $this->assertSame('', $run->errorOutput);
        $this->assertFileDoesNotExist("{$this->docker->home}/journal/reports/stopped-services");
    }

    public function test_a_service_report_of_the_machine_starts_what_docker_gave_up_on(): void
    {
        file_put_contents("{$this->docker->home}/inspect", self::line('agent-docker', 'exited', 137, 'memory', '-'));

        $this->reportServices();
        $this->reportServices();

        $this->assertContains(self::UP, $this->calls());
    }

    /**
     * @param  string  $service
     * @param  string  $state
     * @param  int  $code
     * @param  string  $memory
     * @param  string  $failed
     * @return string
     */
    private static function line(string $service, string $state, int $code, string $memory, string $failed): string
    {
        $start = '2026-12-29T06:00:00Z';

        return "/journal-{$service}-1\t{$service}\t1\t{$state}\t\t{$start}\t3\t{$code}\t{$memory}\t{$failed}\n";
    }

    /**
     * @param  string  $lines
     * @return void
     */
    private function report(string $lines): void
    {
        file_put_contents("{$this->docker->home}/journal/reports/services", $lines);
    }

    /**
     * @param  int  $at
     * @param  string  $mode
     * @param  string  $first
     * @return ShellRun
     */
    private function watch(int $at, string $mode = 'start', string $first = ':'): ShellRun
    {
        file_put_contents("{$this->docker->home}/journal/reports/reported", "{$at}\n");

        return $this->shell("{$first}\nwatch_stopped_services \"\$HOME/journal\" \"\$HOME/journal/reports\" {$mode}\n");
    }

    /**
     * @return void
     */
    private function reportServices(): void
    {
        $this->shell("write_service_report \"\$HOME/journal\" \"\$HOME/journal/reports\"\n");
    }

    /**
     * @param  string  $call
     * @return ShellRun
     */
    private function shell(string $call): ShellRun
    {
        $library = dirname(__DIR__, 2).'/scripts/lib';
        $script = "{$this->docker->home}/watch.sh";

        file_put_contents($script, "set -eu\n. {$library}/lock.sh\n. {$library}/stopped-services.sh\n"
            .". {$library}/service-report.sh\n{$call}");

        $run = $this->docker->run($script);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $run;
    }

    /**
     * @return list<string>
     */
    private function calls(): array
    {
        $calls = "{$this->docker->home}/calls";

        if (is_file($calls)) {
            return (array) file($calls, FILE_IGNORE_NEW_LINES);
        }

        return [];
    }

    /**
     * @return string
     */
    private function stoppedReport(): string
    {
        return (string) file_get_contents("{$this->docker->home}/journal/reports/stopped-services");
    }
}
