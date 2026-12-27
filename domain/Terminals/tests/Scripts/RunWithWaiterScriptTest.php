<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('resources/terminal-drivers/codex/run-with-waiter.sh')]
final class RunWithWaiterScriptTest extends EngineTestCase
{
    public function test_the_waiter_runs_beside_the_driver_as_its_child_and_knows_the_display(): void
    {
        $folder = sys_get_temp_dir().'/run-with-waiter-'.Str::random(8);

        File::ensureDirectoryExists($folder);
        File::copy(base_path('resources/terminal-drivers/codex/run-with-waiter.sh'), "{$folder}/run-with-waiter.sh");
        File::put("{$folder}/wait-for-work.sh", 'printf "%s" "$PPID $1 $2 $3 $JOURNAL_DISPLAY_FOLDER" > "$2/waiter"');

        $driver = 'printf "%s" "$$ $1" > "$0/driver"; while [ ! -s "$0/waiter" ]; do sleep 0.1; done';

        $result = Process::timeout(10)
            ->env(['JOURNAL_DISPLAY_FOLDER' => '/display', 'JOURNAL_PROJECT_ROOT' => '/project'])
            ->run(['sh', "{$folder}/run-with-waiter.sh", 'codex', $folder, 'sh', '-c', $driver, $folder, 'two words']);

        $this->assertTrue($result->successful(), $result->errorOutput());

        $driverId = Str::before(File::get("{$folder}/driver"), ' ');

        $this->assertSame("{$driverId} two words", File::get("{$folder}/driver"));
        $this->assertSame("{$driverId} codex {$folder} /project /display", File::get("{$folder}/waiter"));

        File::deleteDirectory($folder);
    }
}
