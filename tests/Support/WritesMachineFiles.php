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
    private function writeMachine(int $total, float $available, int $cores = 8, float $freeSwap = 0): void
    {
        $folder = $this->machineFolder();
        $totalKilobytes = $total * 1024 ** 2;
        $availableKilobytes = (int) ($available * 1024 ** 2);
        $freeSwapKilobytes = (int) ($freeSwap * 1024 ** 2);

        $lines = [
            "MemTotal: {$totalKilobytes} kB",
            "MemAvailable: {$availableKilobytes} kB",
            "SwapFree: {$freeSwapKilobytes} kB",
        ];

        File::put("{$folder}/meminfo", implode("\n", $lines)."\n");
        File::put("{$folder}/cpuinfo", str_repeat("processor\t: 0\n", $cores));
    }

    /**
     * Writes that the container of the journal started so many minutes ago, on a machine that runs for a day.
     */
    private function writeJournalStart(int $minutesAgo): void
    {
        $folder = $this->machineFolder();
        $day = 24 * 3600;
        $ticks = 100 * ($day - 60 * $minutesAgo);

        File::ensureDirectoryExists("{$folder}/1");

        File::put("{$folder}/uptime", "{$day}.00 123456.78\n");
        File::put("{$folder}/1/stat", '1 (docker init) S '.implode(' ', range(4, 21))." {$ticks} 942080 19\n");

        // What was read of the machine before is not held for what reads it now.
        $this->forgetSharedServices();
    }

    /**
     * A new folder the journal reads its machine from, removed with the test.
     */
    private function machineFolder(): string
    {
        $folder = sys_get_temp_dir().'/journal-machine-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        config(['journal.machine_folder' => $folder]);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        return $folder;
    }
}
