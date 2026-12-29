<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Writes what the updater on the host reports, as the updater does, for the journal to read.
 */
trait WritesUpdaterReports
{
    /**
     * Reports the services as running now, each with the processor and the memory it uses.
     *
     * @param  array<string, array{string, string}>  $usages  by the name of the service
     */
    private function writeServices(array $usages): void
    {
        $services = '';
        $usage = '';

        foreach ($usages as $service => [$processor, $memory]) {
            $name = "journal-fake-{$service}-1";

            $services .= "/{$name}\t{$service}\t1\trunning\thealthy\t2026-12-15T02:33:51.19496546Z\t0\n";
            $usage .= "{$name}\t{$processor}\t{$memory} / 16GiB\n";
        }

        $this->writeReport('services', $services);
        $this->writeReport('usage', $usage);
        $this->writeReport('reported', time()."\n");
    }

    /**
     * Reports containers that are not of the journal, each with the memory it uses, the folder it was started from and
     * what it mounts.
     *
     * @param  array<string, array{string, string, string}>  $containers  by their name
     */
    private function writeOutsideContainers(array $containers): void
    {
        $usage = '';
        $origins = '';

        foreach ($containers as $name => [$memory, $startedIn, $mounts]) {
            $usage .= "{$name}\t1.00%\t{$memory} / 16GiB\n";
            $origins .= "{$name}\t{$startedIn}\t{$mounts}\n";
        }

        $this->writeReport('outside-usage', $usage);
        $this->writeReport('origins', $origins);
    }

    /**
     * Writes one file of the report.
     */
    private function writeReport(string $name, string $text): void
    {
        File::put($this->reportFolder()."/{$name}", $text);
    }

    /**
     * The folder of the reports, which is made once and removed with the test.
     */
    private function reportFolder(): string
    {
        $folder = (string) config('journal.updates.folder');

        if (! File::isDirectory("{$folder}/reports") || ! str_starts_with($folder, sys_get_temp_dir())) {
            $folder = sys_get_temp_dir().'/journal-updates-'.Str::random(8);

            File::ensureDirectoryExists("{$folder}/reports");

            config(['journal.updates.folder' => $folder]);

            $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));
        }

        return "{$folder}/reports";
    }

    /**
     * Opens the pages of the journal at the address on the home network, as its host reports it.
     */
    protected function openHomeNetworkAt(string $address): void
    {
        $folder = $this->reportFolder().'/network';

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/address", $address);
    }
}
