<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Docker\Contracts\DiskSpaceReader;
use App\Engine\Docker\Dto\MountSource;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Projects\Contracts\CommitExporter;
use Domain\Projects\Enums\CommitExportOutcome;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

/**
 * The saved copy of each demo's commit, which stays when the agent's copy is gone.
 */
final readonly class DemoSources
{
    private const int FREE_BYTES_LIMIT = 5 * 1024 ** 3;

    private const int DOCKERFILE_BYTES_LIMIT = 64 * 1024;

    private const int BLOCK_BYTES = 4096;

    public function __construct(
        private CommitExporter $exporter,
        private DockerIgnore $ignore,
        private DiskSpaceReader $disks,
        private Filesystem $files,
        #[Config('demos.sources_folder')]
        private string $root,
    ) {}

    /**
     * The name of the saved copy of a commit inside the folder of all copies.
     */
    public static function nameOf(string $projectId, string $commit): string
    {
        return "{$projectId}-{$commit}";
    }

    /**
     * Saves the commit unless it is saved, and gives the command of its Dockerfile. A refused copy is not kept.
     *
     * @param  string  $projectId
     * @param  string  $commit
     * @param  string  $file
     * @return non-empty-list<string>
     *
     * @throws DemoRefused
     */
    public function save(string $projectId, string $commit, string $file): array
    {
        $folder = $this->folderOf($projectId, $commit);

        if ($this->files->isDirectory($folder)) {
            return $this->commandIn($folder, $file);
        }

        $unchecked = $folder.'.'.Str::lower((string) Str::ulid());

        try {
            $this->export($projectId, $commit, $unchecked);

            $command = $this->commandIn($unchecked, $file);

            $this->keep($unchecked, $folder);

            return $command;
        } finally {
            $this->files->deleteDirectory($unchecked);
        }
    }

    /**
     * The command of the Dockerfile in the saved copy.
     *
     * @param  string  $projectId
     * @param  string  $commit
     * @param  string  $file
     * @return non-empty-list<string>
     *
     * @throws DemoRefused
     */
    public function commandOf(string $projectId, string $commit, string $file): array
    {
        return $this->commandIn($this->folderOf($projectId, $commit), $file);
    }

    /**
     * The bytes the saved copy takes on the disk: each file in whole blocks of 4 KB, each folder as one.
     */
    public function bytesOf(string $projectId, string $commit): int
    {
        $entries = Finder::create()
            ->in($this->folderOf($projectId, $commit))
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $sizes = array_map(self::onDisk(...), iterator_to_array($entries, false));

        return array_sum($sizes);
    }

    /**
     * Removes the saved copy; whether it is gone.
     */
    public function remove(string $projectId, string $commit): bool
    {
        $folder = $this->folderOf($projectId, $commit);

        $this->files->deleteDirectory($folder);

        return ! $this->files->isDirectory($folder);
    }

    /**
     * The whole blocks a file or folder takes.
     */
    private static function onDisk(SplFileInfo $entry): int
    {
        $bytes = $entry->isDir() ? self::BLOCK_BYTES : max(1, $entry->getSize());

        return (int) ceil($bytes / self::BLOCK_BYTES) * self::BLOCK_BYTES;
    }

    /**
     * Where the saved copy of the commit is.
     */
    private function folderOf(string $projectId, string $commit): string
    {
        return "{$this->root}/".self::nameOf($projectId, $commit);
    }

    /**
     * The command of the Dockerfile in the folder.
     *
     * @param  string  $folder
     * @param  string  $file
     * @return non-empty-list<string>
     *
     * @throws DemoRefused
     */
    private function commandIn(string $folder, string $file): array
    {
        $path = "{$folder}/{$file}";
        $isInside = ! str_contains("/{$file}/", '/../') && ! str_starts_with($file, '/');

        throw_unless($isInside && $this->files->isFile($path), DemoRefused::missingFile($file));
        throw_if($this->files->size($path) > self::DOCKERFILE_BYTES_LIMIT, DemoRefused::fileTooLarge($file));

        return DemoDockerfile::commandOf($this->files->get($path));
    }

    /**
     * Takes the files out of the project, when the disk has room, without what .dockerignore excludes.
     */
    private function export(string $projectId, string $commit, string $folder): void
    {
        $this->files->ensureDirectoryExists($this->root);

        $this->assertRoom();

        $export = $this->exporter->export($projectId, $commit, $folder);

        throw_if($export->outcome->is(CommitExportOutcome::MissingCommit), DemoRefused::missingCommit());
        throw_if($export->outcome->is(CommitExportOutcome::TooLarge), DemoRefused::commitTooLarge());

        foreach ($export->refusedPath as $path) {
            throw DemoRefused::unsafePath($path);
        }

        $this->assertRoom();

        $this->ignore->apply($folder);
    }

    /**
     * Gives a checked copy its name; one that another call saved first stays.
     */
    private function keep(string $unchecked, string $folder): void
    {
        if (! $this->files->isDirectory($folder)) {
            $this->files->moveDirectory($unchecked, $folder);
        }
    }

    /**
     * Refuses when too little of the disk is free.
     */
    private function assertRoom(): void
    {
        $free = $this->disks->read(MountSource::of($this->root))->freeBytes;

        throw_if($free < self::FREE_BYTES_LIMIT, DemoRefused::diskFull());
    }
}
