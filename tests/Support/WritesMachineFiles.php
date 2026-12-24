<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Gives a test a machine with the memory and the processors it names, in place of the one of all tests.
 */
trait WritesMachineFiles
{
    /**
     * Writes what the system tells about a machine with this memory, in gigabytes, and has the journal read it.
     */
    private function writeMachine(int $total, float $available, int $cores = 8): void
    {
        $folder = sys_get_temp_dir().'/journal-machine-'.Str::random(8);
        $totalKilobytes = $total * 1024 ** 2;
        $availableKilobytes = (int) ($available * 1024 ** 2);
        $lines = ["MemTotal: {$totalKilobytes} kB", "MemAvailable: {$availableKilobytes} kB"];

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/meminfo", implode("\n", $lines)."\n");
        File::put("{$folder}/cpuinfo", str_repeat("processor\t: 0\n", $cores));

        config(['journal.machine_folder' => $folder]);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));
    }
}
