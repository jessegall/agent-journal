<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * Reads the memory of a Mac that the test plays, in place of the computer it runs on.
 */
#[ScriptTest('domain/Terminals/resources/terminal/lib/machine-memory.sh')]
final class MachineMemoryScriptTest extends EngineTestCase
{
    #[TestWith([1, 'no'])]
    #[TestWith([2, 'yes'])]
    #[TestWith([4, 'yes'])]
    public function test_a_mac_says_itself_when_it_is_short_of_memory(int $level, string $isShort): void
    {
        $folder = sys_get_temp_dir().'/machine-memory-'.Str::random(8);

        File::ensureDirectoryExists($folder);
        File::put(
            "{$folder}/sysctl",
            "#!/bin/sh\ncase \"\$2\" in hw.memsize) echo 25769803776 ;; *) echo {$level} ;; esac\n",
        );
        File::chmod("{$folder}/sysctl", 0755);

        $output = $this->readWith("{$folder}:".getenv('PATH'));

        File::deleteDirectory($folder);

        $this->assertSame("total=25769803776,short={$isShort}\n", $output);
    }

    public function test_linux_tells_all_its_memory(): void
    {
        $this->assertMatchesRegularExpression(
            '/^total=[1-9]\d+,short=(yes|no)\n$/',
            $this->readWith((string) getenv('PATH')),
        );
    }

    private function readWith(string $path): string
    {
        $script = base_path('domain/Terminals/resources/terminal/lib/machine-memory.sh');

        return Process::env(['PATH' => $path])->run(['sh', '-c', '. "$0"; machine_memory', $script])->output();
    }
}
