<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\FilesystemAdapter;

/**
 * The folders of the frozen copies, one for each, on a disk of their own. A copy is filled in a folder beside them and
 * moved to its place as a whole. Beside them each artifact keeps the public files of its last copy.
 */
final readonly class ReleaseDisk
{
    /**
     * The name of the playing file in the folder of a copy.
     */
    public const string PLAY = 'play';

    private const string DISK = 'artifact-releases';

    private const string STAGING = 'staging';

    private const string KEPT = 'kept';

    private const string PAGE = '.html';

    private const string WORDS = '.words';

    public function __construct(private Factory $disks, private JournalFilesystem $files) {}

    /**
     * Writes a file of a copy that is being filled; false when it could not be written whole.
     */
    public function stage(string $releaseId, string $name, string $content): bool
    {
        $folder = $this->disk()->path(self::STAGING.'/'.$releaseId);

        $this->files->ensureDirectoryExists($folder);

        return $this->files->put($folder.'/'.$name, $content) === strlen($content);
    }

    /**
     * Moves the filled folder of the copy to its place, in one step.
     */
    public function publish(string $releaseId): bool
    {
        $folder = $this->disk()->path($releaseId);

        if ($this->files->isDirectory($folder)) {
            $this->files->deleteDirectory($folder);
        }

        return $this->files->moveDirectory($this->disk()->path(self::STAGING.'/'.$releaseId), $folder);
    }

    /**
     * The bytes of the file of the copy at the position; none when there is no plain file there.
     *
     * @param  string  $releaseId
     * @param  int  $position
     * @return Option<string>
     */
    public function read(string $releaseId, int $position): Option
    {
        return $this->fileOf($releaseId, (string) $position);
    }

    /**
     * The bytes of the playing file of the copy; none when there is no plain file there.
     *
     * @param  string  $releaseId
     * @return Option<string>
     */
    public function readPlay(string $releaseId): Option
    {
        return $this->fileOf($releaseId, self::PLAY);
    }

    /**
     * Removes the folder of the copy, when there is one.
     */
    public function remove(string $releaseId): void
    {
        foreach ([$releaseId, self::STAGING.'/'.$releaseId] as $name) {
            $folder = $this->disk()->path($name);

            if ($this->files->isDirectory($folder)) {
                $this->files->deleteDirectory($folder);
            }
        }
    }

    /**
     * The copies that have a folder, filled or being filled.
     *
     * @return list<string>
     */
    public function releaseIds(): array
    {
        $staged = array_map(basename(...), $this->disk()->directories(self::STAGING));
        $placed = array_diff($this->disk()->directories(), [self::STAGING, self::KEPT]);

        return array_values(array_unique([...$placed, ...$staged]));
    }

    /**
     * Keeps a public file and its words for the next copy of the artifact, each in one step.
     */
    public function keep(string $artifactId, string $key, string $page, string $words): void
    {
        $folder = $this->disk()->path(self::KEPT.'/'.$artifactId);

        $this->files->ensureDirectoryExists($folder);

        $this->files->replace($folder.'/'.$key.self::WORDS, $words);
        $this->files->replace($folder.'/'.$key.self::PAGE, $page);
    }

    /**
     * The kept public file of the key; none when there is none.
     *
     * @param  string  $artifactId
     * @param  string  $key
     * @return Option<string>
     */
    public function keptPage(string $artifactId, string $key): Option
    {
        return $this->fileOf(self::KEPT.'/'.$artifactId, $key.self::PAGE);
    }

    /**
     * The words of the kept public file of the key; none when there are none.
     *
     * @param  string  $artifactId
     * @param  string  $key
     * @return Option<string>
     */
    public function keptWords(string $artifactId, string $key): Option
    {
        return $this->fileOf(self::KEPT.'/'.$artifactId, $key.self::WORDS);
    }

    /**
     * Removes the kept files of the artifact whose keys are not named.
     *
     * @param  string  $artifactId
     * @param  list<string>  $keys
     * @return void
     */
    public function keepOnly(string $artifactId, array $keys): void
    {
        $named = array_flip($keys);

        foreach ($this->disk()->files(self::KEPT.'/'.$artifactId) as $path) {
            if (! isset($named[pathinfo($path, PATHINFO_FILENAME)])) {
                $this->disk()->delete($path);
            }
        }
    }

    /**
     * The artifacts that have kept files.
     *
     * @return list<string>
     */
    public function keptArtifactIds(): array
    {
        return array_map(basename(...), $this->disk()->directories(self::KEPT));
    }

    /**
     * Removes the kept files of the artifact.
     */
    public function removeKept(string $artifactId): void
    {
        $folder = $this->disk()->path(self::KEPT.'/'.$artifactId);

        if ($this->files->isDirectory($folder)) {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * @param  string  $releaseId
     * @param  string  $name
     * @return Option<string>
     */
    private function fileOf(string $releaseId, string $name): Option
    {
        $path = $this->disk()->path($releaseId.'/'.$name);

        if (! $this->files->exists($path) || $this->files->type($path) !== 'file') {
            return new None();
        }

        return new Some($this->files->get($path));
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
