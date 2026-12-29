<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use Illuminate\Support\Str;

/**
 * Counts the files that are read, written and looked for, by their folder and kind and without what differs each time.
 */
final readonly class FileCounter
{
    /**
     * @param  WorkCounts  $counts
     * @param  string  $root  the folder of the journal, which is left out of the names
     */
    public function __construct(private WorkCounts $counts, private string $root) {}

    public function countRead(string $path, int $bytes): void
    {
        $this->counts->count('files read', $this->nameOf($path));
        $this->counts->count('bytes of files read', $this->nameOf($path), $bytes);
    }

    public function countWritten(string $path, int $bytes): void
    {
        $this->counts->count('files written', $this->nameOf($path));
        $this->counts->count('bytes of files written', $this->nameOf($path), $bytes);
    }

    public function countRemoved(string $path): void
    {
        $this->counts->count('files removed', $this->nameOf($path));
    }

    public function countLook(string $path): void
    {
        $this->counts->count('files looked for', $this->nameOf($path));
    }

    public function countList(string $folder): void
    {
        $this->counts->count('folders listed', $this->nameOf("{$folder}/*"));
    }

    /**
     * The folder of the file with its kind, such as storage/app/#/*.md.
     */
    private function nameOf(string $path): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $folder = Str::chopStart(dirname($path), $this->root.'/');

        return WorkCounts::nameOf($extension === '' ? "{$folder}/*" : "{$folder}/*.{$extension}");
    }
}
