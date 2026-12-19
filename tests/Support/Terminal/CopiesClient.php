<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

use Illuminate\Support\Facades\Process;

/**
 * Lays out the terminal client as the installer copies it from a release, for a script test.
 */
trait CopiesClient
{
    /**
     * The folder in the given one that holds every file of the client.
     */
    private function clientIn(string $folder): string
    {
        $client = "{$folder}/client";
        $copy = '. "$0/installer/lib/client.sh" && copy_client_files "$0" "$1"';

        Process::run(['sh', '-c', $copy, base_path(), $client])->throw();

        return $client;
    }
}
