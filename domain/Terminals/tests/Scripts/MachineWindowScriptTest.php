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

        File::put($folder.'/window.sh', str_replace('@STOP@', "'Stop · Ctrl+C'", $window));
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
