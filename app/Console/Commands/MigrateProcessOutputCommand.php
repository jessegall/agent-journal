<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Processes\ProcessOutputCopy;
use App\Support\Files\Contracts\FileService;
use Illuminate\Console\Command;

/**
 * Copies the output runs recorded before into the shared output volume while its writers are stopped, and names every
 * chunk that is missing or differs from its record, so nothing switches to the volume before the copy is whole.
 */
final class MigrateProcessOutputCommand extends Command
{
    protected $signature = 'process:migrate-output {from : The folder that held the output before}';

    protected $description = 'Copy the recorded output into the shared output volume and check every chunk';

    public function handle(ProcessOutputCopy $copy, FileService $files): int
    {
        $faults = $copy->copyFrom($files->filePathOf((string) $this->argument('from')));

        foreach ($faults as $fault) {
            $this->error($fault);
        }

        if ($faults !== []) {
            return self::FAILURE;
        }

        $this->line('Every recorded chunk is in the output volume and matches its record.');

        return self::SUCCESS;
    }
}
