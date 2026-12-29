<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Files\Contracts\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Data\BundleManifestData;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps each verified part beside its bundle until the complete file is available.
 */
#[Scoped]
final readonly class BundleFiles
{
    public function __construct(
        private Filesystem $files,
        private JournalFilesystem $bytes,
        #[Config('projects.bundles_folder')]
        private string $root,
    ) {}

    /**
     * Accepts a part only when it has the expected size and digest, or already arrived with the same bytes.
     */
    public function receive(string $folder, BundleManifestData $manifest, int $part, string $digest, string $bytes): bool
    {
        $size = $manifest->bytesAt($part);

        if ($part < 0 || $size === 0 || strlen($bytes) !== $size || ! self::matches($bytes, $digest)) {
            return false;
        }

        $path = $this->partOf($folder, $part);

        if ($this->files->exists($path)) {
            return $this->files->hash($path, 'sha256') === $digest;
        }

        $this->files->replace($path, $bytes, 0600);

        return true;
    }

    /**
     * The complete file when all its parts arrived and the whole digest agrees.
     *
     * @param  string  $folder
     * @param  BundleManifestData  $manifest
     * @return Option<string>
     */
    public function assemble(string $folder, BundleManifestData $manifest): Option
    {
        $complete = "{$folder}/received.bundle";

        if ($this->files->exists($complete)) {
            return $this->checked($complete, $manifest);
        }

        $attempt = "{$folder}/assembling-".Str::ulid();

        try {
            if (! $this->join($folder, $manifest, $attempt)) {
                return new None();
            }

            if ($this->checked($attempt, $manifest)->isEmpty() || ! $this->files->move($attempt, $complete)) {
                return new None();
            }

            return new Some($complete);
        } finally {
            $this->files->delete($attempt);
        }
    }

    /**
     * The dedicated folder of one copy's bundle in this project.
     */
    public function openFolder(string $projectId, string $transferId): string
    {
        $folder = $this->folderOf($projectId, $transferId);

        $this->files->ensureDirectoryExists($folder, 0700);

        return $folder;
    }

    /**
     * Erases the private files of the completed or cancelled transfer.
     */
    public function forget(string $projectId, string $bundleId): void
    {
        $folder = $this->folderOf($projectId, $bundleId);

        $this->files->deleteDirectory($folder);
    }

    /**
     * Removes the parts that were sent and the file made of them, and leaves the bundle its reader gets.
     */
    public function forgetReceived(string $projectId, string $bundleId): void
    {
        $folder = $this->folderOf($projectId, $bundleId);

        $this->files->delete(["{$folder}/received.bundle", ...$this->files->glob("{$folder}/part-*")]);
    }

    /**
     * The projects that have a folder here.
     *
     * @return list<string>
     */
    public function projectIds(): array
    {
        return $this->idsIn($this->root);
    }

    /**
     * The bundles of the project that have a folder here.
     *
     * @param  string  $projectId
     * @return list<string>
     */
    public function bundleIds(string $projectId): array
    {
        return $this->idsIn("{$this->root}/{$projectId}");
    }

    /**
     * Removes every bundle of the project and its Git store.
     */
    public function forgetProject(string $projectId): void
    {
        $this->files->deleteDirectory("{$this->root}/{$projectId}");
    }

    /**
     * The folders in this one that are named by the id of a record.
     *
     * @param  string  $folder
     * @return list<string>
     */
    private function idsIn(string $folder): array
    {
        if (! $this->files->isDirectory($folder)) {
            return [];
        }

        $names = array_map($this->files->basename(...), $this->files->directories($folder));

        return array_values(array_filter($names, Str::isUlid(...)));
    }

    /**
     * The isolated Git object store shared by bundles of this project.
     */
    public function openStore(string $projectId): string
    {
        if (! Str::isUlid($projectId)) {
            throw new InvalidArgumentException('A project bundle store needs a project id.');
        }

        $store = "{$this->root}/{$projectId}/store.git";

        $this->files->ensureDirectoryExists(dirname($store), 0700);
        $this->files->ensureDirectoryExists($store, 0777);

        $this->files->chmod($store, 0777);

        return $store;
    }

    /**
     * The file a finished pack or assembly makes in this folder.
     */
    public function pathOf(string $folder): string
    {
        return "{$folder}/history.bundle";
    }

    /**
     * A checked range of the assembled file, or none outside the manifest.
     *
     * @param  string  $folder
     * @param  BundleManifestData  $manifest
     * @param  int  $part
     * @return Option<string>
     */
    public function part(string $folder, BundleManifestData $manifest, int $part): Option
    {
        $path = $this->pathOf($folder);
        $size = $manifest->bytesAt($part);

        if ($size === 0 || ! $this->files->isFile($path)) {
            return new None();
        }

        $offset = $part * BundleManifestData::PART_SIZE;
        $bytes = $this->bytes->startOf($path, $size, $offset);

        return Option::when(strlen($bytes) === $size, $bytes);
    }

    /**
     * Whether each part was present with the expected size and could be appended in order.
     */
    private function join(string $folder, BundleManifestData $manifest, string $attempt): bool
    {
        $this->bytes->putEmpty($attempt);

        $this->files->chmod($attempt, 0600);

        for ($part = 0; $part < $manifest->parts(); $part++) {
            $path = $this->partOf($folder, $part);

            if (! $this->files->exists($path) || $this->files->size($path) !== $manifest->bytesAt($part)) {
                return false;
            }

            $bytes = $this->files->get($path);

            if ($this->files->append($attempt, $bytes) !== strlen($bytes)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The file when its length and digest agree with the manifest.
     *
     * @param  string  $path
     * @param  BundleManifestData  $manifest
     * @return Option<string>
     */
    private function checked(string $path, BundleManifestData $manifest): Option
    {
        $matches = $this->files->size($path) === $manifest->bytes
            && $this->files->hash($path, 'sha256') === $manifest->digest;

        return Option::when($matches, $path);
    }

    /**
     * The path of one numbered part inside the bundle folder.
     */
    private function partOf(string $folder, int $part): string
    {
        return "{$folder}/part-{$part}";
    }

    /**
     * The staging path of the given project transfer.
     */
    private function folderOf(string $projectId, string $transferId): string
    {
        if (! Str::isUlid($projectId) || ! Str::isUlid($transferId)) {
            throw new InvalidArgumentException('A project bundle needs two record ids.');
        }

        return "{$this->root}/{$projectId}/{$transferId}";
    }

    /**
     * Whether the part has the advertised digest.
     */
    private static function matches(string $bytes, string $digest): bool
    {
        return hash('sha256', $bytes) === $digest;
    }
}
