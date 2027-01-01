<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/connect-window.sh')]
final class MachineWindowScriptTest extends EngineTestCase
{
    public function test_the_text_window_rests_after_a_minute_and_reads_new_status_without_starting_cat(): void
    {
        $folder = $this->machineFolder();
        $path = $folder.'/window.sh';
        File::put($path, Str::beforeLast(File::get($path), 'main "$@"'));

        $script = <<<'SHELL'
            . "$1/window.sh"
            tick=0
            worker_pid=1
            kill() { [ "$tick" -lt 74 ]; }
            cat() { printf '.\n' >> "$1.reads"; command cat "$@"; }
            sleep() {
                printf '%s\n' "$1" >> "$state/sleeps"
                tick=$((tick + $1))
                case "$tick" in
                    2) printf 'Connecting\n' > "$state/status" ;;
                    72) printf 'Online\n\nAda · Running\n\n' > "$state/status" ;;
                    74) printf 'Offline\n' > "$state/status" ;;
                esac
            }
            state="$1/state"
            printf 'Starting\n' > "$state/status"
            show_changes "$state"
            SHELL;

        $result = Process::run(['sh', '-c', $script, $path, $folder]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertFileDoesNotExist($folder.'/state/status.reads');
        $sleeps = File::lines($folder.'/state/sleeps')->filter()->values()->all();
        $this->assertSame([...array_fill(0, 62, '1'), '5', '5', '1', '1'], $sleeps);
        $expected = "Starting\n\nStop · Ctrl+C\nConnecting\n\nStop · Ctrl+C\n"
            ."Online\n\nAda · Running\n\nStop · Ctrl+C\nOffline\n";
        $this->assertSame($expected, $result->output());
    }

    public function test_the_window_starts_a_worker_and_shows_its_last_status_before_leaving(): void
    {
        $folder = $this->machineFolder();

        $result = Process::path($folder)->run(['sh', $folder.'/window.sh', $folder.'/machine.json']);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('Laptop 2 · Online', $result->output());
        $this->assertStringContainsString('Ada · Running', $result->output());
        $this->assertDirectoryDoesNotExist($folder.'/window');
    }

    public function test_a_lock_a_window_left_half_made_is_taken_over_once_it_is_a_minute_old(): void
    {
        $folder = $this->machineFolder();
        $command = ['sh', $folder.'/window.sh', $folder.'/machine.json'];

        File::ensureDirectoryExists($folder.'/window');

        $this->assertSame(1, Process::path($folder)->run($command)->exitCode());

        touch($folder.'/window', now()->subMinutes(3)->getTimestamp());

        $result = Process::path($folder)->run($command);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('Laptop 2 · Online', $result->output());
    }

    /**
     * The folder of a connected machine, with the window and a worker that says how it stands.
     */
    private function machineFolder(): string
    {
        $folder = sys_get_temp_dir().'/machine-window-'.Str::random(8);

        File::ensureDirectoryExists($folder.'/state');

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        $window = File::get(base_path('domain/Terminals/resources/terminal/connect-window.sh'));

        $loginPath = File::get(base_path('resources/terminal/lib/login-path.sh'));

        File::put($folder.'/window.sh', strtr($window, [
            '@STOP@' => "'Stop · Ctrl+C'",
            '@LOGIN_PATH@' => $loginPath,
        ]));
        File::put($folder.'/machine.json', '{}');

        $worker = <<<'SH'
            #!/bin/sh
            [ "$2" = --window ] && kill -0 "$3" || exit 2
            printf 'Laptop 2 · Online\nAda · Running\n' > "${1%/*}/state/status"
            SH;

        File::put($folder.'/connect-worker.sh', $worker);

        return $folder;
    }
}
