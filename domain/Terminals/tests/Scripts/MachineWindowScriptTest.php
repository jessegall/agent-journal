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

        $result = Process::path($folder)->run(['sh', $folder.'/window.sh', $folder.'/machine.json']);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('Laptop 2 · Online', $result->output());
        $this->assertStringContainsString('Ada · Running', $result->output());
        $this->assertDirectoryDoesNotExist($folder.'/window');
    }
}
