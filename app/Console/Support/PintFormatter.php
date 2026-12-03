<?php

declare(strict_types=1);

namespace App\Console\Support;

use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Process\Factory as ProcessFactory;

/**
 * A generated PHP source as Pint writes it, so a generator's check compares what it would write with the file on disk.
 */
final readonly class PintFormatter
{
    public function __construct(private ProcessFactory $processes, private Files $files) {}

    public function formatted(string $source): string
    {
        return $this->files->scratch(function (FilePath $scratch) use ($source) {
            $this->files->write($scratch, $source);

            $this->processes->newPendingProcess()->path(base_path())->run([
                'vendor/bin/pint',
                $this->files->realPath($scratch),
            ]);

            return $this->files->read($scratch);
        }, '.php');
    }

    /**
     * Each source as Pint formats it, by its key, all formatted in one run.
     *
     * @param  array<string, string>  $sources
     * @return array<string, string>
     */
    public function formattedAll(array $sources): array
    {
        return $this->files->scratchFolder(function (FilePath $folder) use ($sources): array {
            $files = [];

            foreach (array_keys($sources) as $index => $key) {
                $files[$key] = $folder->child("{$index}.php");
                $this->files->write($files[$key], $sources[$key]);
            }

            $this->processes->newPendingProcess()->path(base_path())->run([
                'vendor/bin/pint',
                $this->files->realPath($folder),
            ]);

            return array_map(fn (FilePath $file) => $this->files->read($file), $files);
        });
    }

    /**
     * Formats the files written at these paths from the project root in place.
     *
     * @param  list<string>  $paths
     */
    public function formatInPlace(array $paths): void
    {
        $this->processes->newPendingProcess()->path(base_path())->run(['vendor/bin/pint', ...$paths]);
    }
}
