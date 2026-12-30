<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Artifacts\Dto\HeldFile;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Str;
use SplFileInfo;

/**
 * The files of artifacts on their private disk, each under its digest.
 */
final readonly class ArtifactDisk
{
    private const string DISK = 'artifacts';

    private const string HELD = 'held';

    private const string HELD_OF_ZIP = 'held-of-zip';

    private const string LEAVING = 'leaving';

    private const int CHUNK = 65_536;

    /**
     * How many of its first bytes say what a file is.
     */
    private const int START = 12;

    public function __construct(private Factory $disks, private JournalFilesystem $files) {}

    /**
     * Writes what the source gives to a file beside the kept ones, and stops before it holds more than the limit.
     *
     * @param  resource  $source
     * @param  int  $limit
     * @param  string  $name  the name of the file in the artifact, for the refusal
     * @param  string  $folder
     * @return HeldFile
     */
    public function hold($source, int $limit, string $name, string $folder = self::HELD): HeldFile
    {
        $path = $this->pathOf($folder.'/'.Str::ulid());
        $hash = hash_init('sha256');
        $size = 0;

        $this->files->ensureDirectoryExists(dirname($path));

        $this->files->putEmpty($path);

        while (! feof($source)) {
            $chunk = (string) fread($source, self::CHUNK);

            // A source that is broken gives nothing and never says it ended.
            if (Option::fromValue($chunk)->isEmpty()) {
                break;
            }

            if ($size + strlen($chunk) > $limit) {
                $this->files->delete($path);

                throw ArtifactRefused::fileTooLarge($name, $limit, $size);
            }

            $this->files->append($path, $chunk);

            hash_update($hash, $chunk);

            $size += strlen($chunk);
        }

        return new HeldFile($path, hash_final($hash), $size, $this->files->startOf($path, self::START));
    }

    /**
     * Holds one file out of a zip, apart from the others, so its bytes count in the room while they wait.
     *
     * @param  resource  $source
     * @param  int  $limit
     * @param  string  $name
     * @return HeldFile
     */
    public function holdOfZip($source, int $limit, string $name): HeldFile
    {
        return $this->hold($source, $limit, $name, self::HELD_OF_ZIP);
    }

    /**
     * How many bytes the files held out of zips take.
     */
    public function bytesHeldOfZips(): int
    {
        $folder = $this->pathOf(self::HELD_OF_ZIP);

        if (! $this->files->isDirectory($folder)) {
            return 0;
        }

        $zips = $this->files->files($folder);

        return array_sum(array_map(static fn (SplFileInfo $file): int => $file->getSize(), $zips));
    }

    /**
     * Writes the text to a file beside the kept ones, and stops before it holds more than the limit.
     *
     * @param  string  $content
     * @param  int  $limit
     * @param  string  $name  the name of the file in the artifact, for the refusal
     * @return HeldFile
     */
    public function holdText(string $content, int $limit, string $name): HeldFile
    {
        $source = Utils::streamFor($content)->detach();

        assert(is_resource($source));

        $held = $this->hold($source, $limit, $name);

        fclose($source);

        return $held;
    }

    /**
     * The bytes of a held file.
     */
    public function readHeld(HeldFile $held): string
    {
        return $this->files->get($held->path);
    }

    /**
     * Moves a held file to where its digest says, over one with the same bytes.
     */
    public function keep(HeldFile $held): void
    {
        $path = $this->keptPathOf($held->digest);

        $this->files->ensureDirectoryExists(dirname($path));

        $this->files->move($held->path, $path);
    }

    /**
     * Drops a held file that is not kept after all.
     */
    public function discard(HeldFile $held): void
    {
        $this->files->delete($held->path);
    }

    /**
     * The bytes of the kept file of the digest.
     */
    public function read(string $digest): string
    {
        return $this->files->get($this->keptPathOf($digest));
    }

    /**
     * Removes the kept file of the digest, unless it is named again: it moves aside first, so a file named between the
     * look and the removal is put back.
     *
     * @param  string  $digest
     * @param  Closure(string): bool  $isNamed
     * @return void
     */
    public function remove(string $digest, Closure $isNamed): void
    {
        $kept = $this->keptPathOf($digest);
        $leaving = $this->pathOf(self::LEAVING.'/'.$digest);

        $this->putBack($digest);

        if (! $this->files->exists($kept)) {
            return;
        }

        $this->files->ensureDirectoryExists(dirname($leaving));

        $this->files->move($kept, $leaving);

        if ($isNamed($digest)) {
            $this->files->move($leaving, $kept);

            return;
        }

        $this->files->delete($leaving);
    }

    /**
     * Puts back a kept file that a removal left aside halfway; a copy that was kept since makes the one aside go.
     */
    public function putBack(string $digest): void
    {
        $kept = $this->keptPathOf($digest);
        $leaving = $this->pathOf(self::LEAVING.'/'.$digest);

        if (! $this->files->exists($leaving)) {
            return;
        }

        if ($this->files->exists($kept)) {
            $this->files->delete($leaving);

            return;
        }

        $this->files->ensureDirectoryExists(dirname($kept));

        $this->files->move($leaving, $kept);
    }

    /**
     * Removes the files that were held since before the moment, which a publish that broke left behind.
     */
    public function removeHeldSince(CarbonImmutable $moment): void
    {
        foreach ([self::HELD, self::HELD_OF_ZIP] as $held) {
            $folder = $this->pathOf($held);

            if (! $this->files->isDirectory($folder)) {
                continue;
            }

            foreach ($this->files->files($folder) as $file) {
                if ($file->getMTime() < $moment->getTimestamp()) {
                    $this->files->delete($file->getPathname());
                }
            }
        }
    }

    /**
     * Where the file of the digest is kept.
     */
    private function keptPathOf(string $digest): string
    {
        return $this->pathOf(substr($digest, 0, 2).'/'.$digest);
    }

    /**
     * The path on this server of a path on the disk.
     */
    private function pathOf(string $path): string
    {
        $disk = $this->disks->disk(self::DISK);

        assert($disk instanceof FilesystemAdapter);

        return $disk->path($path);
    }
}
