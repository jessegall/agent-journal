<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

#[ScriptTest('resources/terminal-programs/codex/run-with-waiter.sh')]
final class RunWithWaiterScriptTest extends EngineTestCase
{
    public function test_the_waiter_runs_beside_the_program_as_its_child_and_knows_the_display(): void
    {
        $folder = sys_get_temp_dir().'/run-with-waiter-'.Str::random(8);

        File::ensureDirectoryExists($folder);
        File::copy(base_path('resources/terminal-programs/codex/run-with-waiter.sh'), "{$folder}/run-with-waiter.sh");
        File::put("{$folder}/wait-for-work.sh", 'printf "%s" "$PPID $1 $2 $JOURNAL_DISPLAY_FOLDER" > "$2/waiter"');

        $program = 'printf "%s" "$$ $1" > "$0/program"; while [ ! -s "$0/waiter" ]; do sleep 0.1; done';

        $result = Process::timeout(10)
            ->env(['JOURNAL_DISPLAY_FOLDER' => '/display'])
            ->run(['sh', "{$folder}/run-with-waiter.sh", 'codex', $folder, 'sh', '-c', $program, $folder, 'two words']);

        $this->assertTrue($result->successful(), $result->errorOutput());

        $programId = Str::before(File::get("{$folder}/program"), ' ');

        $this->assertSame("{$programId} two words", File::get("{$folder}/program"));
        $this->assertSame("{$programId} codex {$folder} /display", File::get("{$folder}/waiter"));

        File::deleteDirectory($folder);
    }
}
