<?php

declare(strict_types=1);

namespace App\Engine\Storage\Sources;

use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;
use Symfony\Component\Finder\SplFileInfo;

/**
 * The dumps of the database an update keeps on the server, which are backups.
 */
final readonly class DatabaseDumpStorage implements StorageSource
{
    public function __construct(
        private Filesystem $files,
        #[Config('journal.database_dumps_folder')]
        private string $folder,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        if (! $this->files->isDirectory($this->folder)) {
            return [];
        }

        // Only the files that lie in the folder itself: the projects' backups below it are counted on their own.
        $bytes = array_sum(array_map(
            static fn (SplFileInfo $file): int => (int) $file->getSize(),
            $this->files->files($this->folder),
        ));

        return [StorageShare::measuredNow(StorageKind::Backups, $bytes)];
    }
}
