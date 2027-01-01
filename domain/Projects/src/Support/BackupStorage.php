<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;
use Symfony\Component\Finder\SplFileInfo;

/**
 * The encrypted backups of projects in their folder, which are never cleared by themselves.
 */
final readonly class BackupStorage implements StorageSource
{
    public function __construct(
        private Filesystem $files,
        #[Config('projects.backups_folder')]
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

        $bytes = array_sum(array_map(
            static fn (SplFileInfo $file): int => (int) $file->getSize(),
            $this->files->allFiles($this->folder, hidden: true),
        ));

        return [StorageShare::measuredNow(StorageKind::Backups, $bytes)];
    }
}
