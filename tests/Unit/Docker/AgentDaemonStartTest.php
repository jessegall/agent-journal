<?php

declare(strict_types=1);

namespace Tests\Unit\Docker;

use Symfony\Component\Process\Process;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * The agent daemon starts through .docker/agent-daemon/start.sh: the view service runs beside the daemon and comes
 * back when it ends, and a daemon with no runner still starts, serving no views.
 */
#[TimeLimit(seconds: 20, reason: 'It runs the start script against stand-in programs and waits for a restart.')]
final class AgentDaemonStartTest extends TestCase
{
    public function test_the_view_service_runs_beside_the_daemon_and_comes_back_after_it_ends(): void
    {
        $folder = $this->standIns(withRunner: true);

        $daemon = $this->start($folder);
        $this->waitFor(fn () => $this->linesOf("{$folder}/service.log") >= 2);
        $daemon->stop();

        $this->assertSame(
            [true, true, true],
            [
                is_file("{$folder}/daemon.log"),
                $this->linesOf("{$folder}/service.log") >= 2,
                str_contains((string) file_get_contents("{$folder}/service.log"), '--socket=/run/agent-docker/views.sock'),
            ],
        );
    }

    public function test_a_daemon_with_no_runner_starts_and_serves_no_views(): void
    {
        $folder = $this->standIns(withRunner: false);

        $daemon = $this->start($folder);
        $this->waitFor(fn () => is_file("{$folder}/daemon.log"));
        $daemon->stop();

        $this->assertSame([true, false], [is_file("{$folder}/daemon.log"), is_file("{$folder}/service.log")]);
    }

    /**
     * A folder of stand-ins: a daemon entrypoint that notes its start and waits, and, when asked, a runner whose view
     * service notes its arguments and ends at once.
     */
    private function standIns(bool $withRunner): string
    {
        $folder = sys_get_temp_dir().'/agent-daemon-start-'.bin2hex(random_bytes(4));
        mkdir($folder);
        file_put_contents("{$folder}/dockerd-entrypoint.sh", "#!/bin/sh\necho \"\$@\" >> {$folder}/daemon.log\nexec sleep 30\n");
        chmod("{$folder}/dockerd-entrypoint.sh", 0o755);

        if ($withRunner) {
            file_put_contents("{$folder}/journal-runner", "#!/bin/sh\necho \"\$@\" >> {$folder}/service.log\nexit 1\n");
            chmod("{$folder}/journal-runner", 0o755);
        }

        return $folder;
    }

    private function start(string $folder): Process
    {
        $daemon = new Process(
            ['sh', base_path('.docker/agent-daemon/start.sh'), 'dockerd', '--host=unix:///tmp/test.sock'],
            $folder,
            ['PATH' => "{$folder}:".getenv('PATH'), 'JOURNAL_RUNNER' => "{$folder}/journal-runner"],
        );
        $daemon->start();

        return $daemon;
    }

    private function waitFor(\Closure $isDone): void
    {
        $deadline = microtime(true) + 10;

        while (! $isDone() && microtime(true) < $deadline) {
            usleep(100_000);
        }
    }

    private function linesOf(string $file): int
    {
        return is_file($file) ? substr_count((string) file_get_contents($file), "\n") : 0;
    }
}
