<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\TransactionLock;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use RuntimeException;

/**
 * Keeps the exact files of every staged release in a folder named after its digest, so two projects on two releases
 * each read their own bytes, and a copy is staged in a folder of its own before it is kept.
 */
final readonly class PluginReleaseDisk implements TemporaryFolderSource
{
    /**
     * The folder under the releases folder that copies are staged in.
     */
    private const string STAGING = 'staging';

    public function __construct(
        private Filesystem $disk,
        private ConnectionInterface $database,
        #[Config('plugins.releases_folder')]
        private string $folder,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        return [TemporaryFolder::in($this->stagingFolder())];
    }

    /**
     * A new empty folder to stage a copy in.
     */
    public function newStagingFolder(): string
    {
        $staging = $this->stagingFolder().'/'.strtolower((string) Str::ulid());

        $this->disk->ensureDirectoryExists($staging);

        return $staging;
    }

    /**
     * Keeps the staged copy as the release of its digest and gives its folder; a copy kept before stays as it was.
     */
    public function keep(string $staging, string $digest): string
    {
        $this->lockOf($digest)->acquire();

        $kept = $this->folderOf($digest);

        if ($this->disk->isDirectory($kept)) {
            $this->disk->deleteDirectory($staging);

            return $kept;
        }

        if (! $this->disk->moveDirectory($staging, $kept)) {
            throw new RuntimeException('Could not keep the staged plugin files.');
        }

        return $kept;
    }

    /**
     * Removes a staged copy that will not be kept.
     */
    public function forget(string $staging): void
    {
        $this->disk->deleteDirectory($staging);
    }

    /**
     * The folder of the release with the digest.
     */
    public function folderOf(string $digest): string
    {
        return $this->folder.'/'.Str::after($digest, 'sha256:');
    }

    /**
     * What the file of the release with the digest holds.
     */
    public function contentOf(string $digest, string $path): string
    {
        return $this->disk->get("{$this->folderOf($digest)}/{$path}");
    }

    /**
     * Whether the files of the release with the digest are kept.
     */
    public function holds(string $digest): bool
    {
        return $this->disk->isDirectory($this->folderOf($digest));
    }

    /**
     * Deletes the files of the release with the digest.
     */
    public function delete(string $digest): void
    {
        $this->disk->deleteDirectory($this->folderOf($digest));
    }

    /**
     * Removes a copy only when no installed release refers to it.
     */
    public function deleteIfUnused(string $digest): void
    {
        $this->database->transaction(function () use ($digest): void {
            $this->lockOf($digest)->acquire();

            if (PluginRelease::queryUnder(Plugin::query())->where('digest', $digest)->doesntExist()) {
                $this->delete($digest);
            }
        });
    }

    /**
     * The lock that keeps staging and deletion of the same installed copy apart.
     */
    private function lockOf(string $digest): TransactionLock
    {
        $name = "plugin-release:{$digest}";

        return TransactionLock::named($this->database, $name);
    }

    /**
     * The folder copies are staged in.
     */
    private function stagingFolder(): string
    {
        return $this->folder.'/'.self::STAGING;
    }
}
