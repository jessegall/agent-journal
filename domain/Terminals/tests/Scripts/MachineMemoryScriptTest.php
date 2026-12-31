<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Reads the memory of a Mac that the test plays, in place of the machine it runs on.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/machine-memory.sh')]
final class MachineMemoryScriptTest extends EngineTestCase
{
    #[TestWith([1, 20, 'no'])]
    #[TestWith([2, 50, 'no'])]
    #[TestWith([2, 20, 'yes'])]
    #[TestWith([4, 50, 'yes'])]
    public function test_a_mac_is_short_when_it_says_so_and_little_of_its_memory_is_free(
        int $level,
        int $freePercent,
        string $isShort,
    ): void {
        $folder = sys_get_temp_dir().'/machine-memory-'.Str::random(8);

        File::ensureDirectoryExists($folder);
        File::put(
            "{$folder}/sysctl",
            <<<SH
                #!/bin/sh
                shift
                for name in "\$@"; do
                    case "\$name" in
                        hw.memsize) echo 25769803776 ;;
                        kern.memorystatus_level) echo {$freePercent} ;;
                        *) echo {$level} ;;
                    esac
                done

                SH,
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

    #[TestWith(["MemTotal: 12000 kB\nMemFree: 1 kB\nMemAvailable: 1001 kB\n", "total=12288000,short=no\n"], 'more than a twelfth')]
    #[TestWith(["MemTotal: 12000 kB\nMemAvailable: 1000 kB\n", "total=12288000,short=yes\n"], 'a twelfth')]
    #[TestWith(["Something: else\n", ''], 'a system that does not tell it')]
    public function test_linux_is_short_when_a_twelfth_or_less_can_be_used(string $told, string $expected): void
    {
        $script = base_path('domain/Terminals/resources/terminal/lib/machine-memory.sh');
        $run = Process::input($told)->run(['sh', '-c', '. "$0"; linux_memory', $script]);

        $this->assertSame($expected, $run->output());
    }

    private function readWith(string $path): string
    {
        $script = base_path('domain/Terminals/resources/terminal/lib/machine-memory.sh');

        return Process::env(['PATH' => $path])->run(['sh', '-c', '. "$0"; machine_memory', $script])->output();
    }
}
