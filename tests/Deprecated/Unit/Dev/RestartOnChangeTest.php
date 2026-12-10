<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Dev;

use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * In development every long-lived PHP process runs under .docker/dev/restart-on-change.sh, which reloads it or starts it
 * again once a PHP file the app runs changes, so no change waits on a hand restart; a test file never counts.
 */
#[TimeLimit(seconds: 40, reason: 'It runs the watcher script against a command and waits for its polls.')]
final class RestartOnChangeTest extends TestCase
{
    public function test_a_changed_php_file_starts_the_command_again(): void
    {
        $folder = sys_get_temp_dir().'/restart-on-change-'.bin2hex(random_bytes(4));
        mkdir("{$folder}/app", recursive: true);
        touch("{$folder}/app/Example.php", time() - 60);
        touch("{$folder}/composer.lock", time() - 60);
        $watcher = new Process(
            ['sh', base_path('.docker/dev/restart-on-change.sh'), 'sh', '-c', 'echo started >> starts.log; sleep 60'],
            $folder,
            ['POLL_SECONDS' => '1', 'QUIET_SECONDS' => '1'],
        );
        $watcher->start();
        $this->waitForStarts($folder, 1);

        touch("{$folder}/app/Example.php");
        $this->waitForStarts($folder, 2);
        $watcher->signal(SIGTERM);
        $watcher->wait();

        $this->assertSame(2, $this->startsIn($folder));
    }

    public function test_a_burst_of_changes_starts_the_command_once_after_the_files_are_still(): void
    {
        $folder = sys_get_temp_dir().'/restart-on-change-'.bin2hex(random_bytes(4));
        mkdir("{$folder}/app", recursive: true);
        touch("{$folder}/app/Example.php", time() - 60);
        touch("{$folder}/composer.lock", time() - 60);
        $watcher = new Process(
            ['sh', base_path('.docker/dev/restart-on-change.sh'), 'sh', '-c', 'echo started >> starts.log; sleep 60'],
            $folder,
            ['POLL_SECONDS' => '1', 'QUIET_SECONDS' => '2'],
        );
        $watcher->start();
        $this->waitForStarts($folder, 1);

        foreach (range(1, 3) as $edit) {
            touch("{$folder}/app/Example.php");
            usleep(700_000);
        }

        $this->waitForStarts($folder, 2);
        usleep(2_500_000);
        $watcher->signal(SIGTERM);
        $watcher->wait();

        $this->assertSame(2, $this->startsIn($folder));
    }

    public function test_a_changed_test_file_leaves_the_command_running(): void
    {
        $folder = sys_get_temp_dir().'/restart-on-change-'.bin2hex(random_bytes(4));
        mkdir("{$folder}/domain/Demo/tests", recursive: true);
        touch("{$folder}/domain/Demo/tests/ExampleTest.php", time() - 60);
        touch("{$folder}/composer.lock", time() - 60);
        $watcher = new Process(
            ['sh', base_path('.docker/dev/restart-on-change.sh'), 'sh', '-c', 'echo started >> starts.log; sleep 60'],
            $folder,
            ['POLL_SECONDS' => '1', 'QUIET_SECONDS' => '1'],
        );
        $watcher->start();
        $this->waitForStarts($folder, 1);

        touch("{$folder}/domain/Demo/tests/ExampleTest.php");
        usleep(3_000_000);
        $watcher->signal(SIGTERM);
        $watcher->wait();

        $this->assertSame(1, $this->startsIn($folder));
    }

    public function test_a_change_runs_the_reload_command_and_keeps_the_command_running(): void
    {
        $folder = sys_get_temp_dir().'/restart-on-change-'.bin2hex(random_bytes(4));
        mkdir("{$folder}/app", recursive: true);
        touch("{$folder}/app/Example.php", time() - 60);
        touch("{$folder}/composer.lock", time() - 60);
        $watcher = new Process(
            ['sh', base_path('.docker/dev/restart-on-change.sh'), 'sh', '-c', 'echo started >> starts.log; sleep 60'],
            $folder,
            ['POLL_SECONDS' => '1', 'QUIET_SECONDS' => '1', 'RELOAD_COMMAND' => 'echo reloaded >> reloads.log'],
        );
        $watcher->start();
        $this->waitForStarts($folder, 1);

        touch("{$folder}/app/Example.php");
        $this->waitForFile("{$folder}/reloads.log");
        $watcher->signal(SIGTERM);
        $watcher->wait();

        $this->assertSame(1, $this->startsIn($folder));
        $this->assertFileExists("{$folder}/reloads.log");
    }

    private function waitForFile(string $path): void
    {
        $deadline = microtime(true) + 10;

        while (! is_file($path) && microtime(true) < $deadline) {
            usleep(100_000);
        }
    }

    private function waitForStarts(string $folder, int $starts): void
    {
        $deadline = microtime(true) + 10;

        while ($this->startsIn($folder) < $starts && microtime(true) < $deadline) {
            usleep(100_000);
        }
    }

    private function startsIn(string $folder): int
    {
        $log = "{$folder}/starts.log";

        return is_file($log) ? substr_count((string) file_get_contents($log), 'started') : 0;
    }
}
