<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Files\JournalFilesystem;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\FilesystemAdapter;

/**
 * The folders of the frozen copies, one for each, on a disk of their own.
 */
final readonly class ReleaseDisk
{
    private const string DISK = 'artifact-releases';

    public function __construct(private Factory $disks, private JournalFilesystem $files) {}

    /**
     * Removes the folder of the copy, when there is one.
     */
    public function remove(string $releaseId): void
    {
        $folder = $this->disk()->path($releaseId);

        if ($this->files->isDirectory($folder)) {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * The copies that have a folder.
     *
     * @return list<string>
     */
    public function releaseIds(): array
    {
        return array_values($this->disk()->directories());
    }

    /**
     * The disk of the copies.
     */
    private function disk(): FilesystemAdapter
    {
        $disk = $this->disks->disk(self::DISK);

        assert($disk instanceof FilesystemAdapter);

        return $disk;
    }
}
