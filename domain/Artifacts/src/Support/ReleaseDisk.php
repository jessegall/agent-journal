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
 * moved to its place as a whole.
 */
final readonly class ReleaseDisk
{
    private const string DISK = 'artifact-releases';

    private const string STAGING = 'staging';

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
     * The words of the file at the position, as they were written down beside it.
     *
     * @param  string  $releaseId
     * @param  int  $position
     * @return Option<string>
     */
    public function words(string $releaseId, int $position): Option
    {
        return $this->fileOf($releaseId, "{$position}.words");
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
        $placed = array_diff($this->disk()->directories(), [self::STAGING]);

        return array_values(array_unique([...$placed, ...$staged]));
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
