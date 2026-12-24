<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Closure;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Dto\LinkFile;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * The files of other journals that came in before the message they belong to. Each waits under its link and its id over
 * there, until that message is written here.
 */
final readonly class HeldFiles
{
    public const string DISK = 'link-files';

    /**
     * How many bytes come in over one link in a day.
     */
    private const int BYTES_PER_DAY = 1_073_741_824;

    private const int DAY_SECONDS = 86_400;

    /**
     * What the name of a file ends with while it comes in.
     */
    private const string UNFINISHED = '.part';

    public function __construct(private FilesystemManager $storage, private RateLimiter $limiter) {}

    /**
     * Whether the file is here already.
     */
    public function has(string $linkId, string $fileId): bool
    {
        return $this->disk()->exists(self::pathOf($linkId, $fileId));
    }

    /**
     * Counts the bytes of a file that wants to come in, and says whether the link has room for them today.
     */
    public function hasRoomFor(string $linkId, int $bytes): bool
    {
        $name = "journal-link:{$linkId}:file-bytes";

        if ($bytes > LinkFile::MOST_BYTES || $this->limiter->attempts($name) + $bytes > self::BYTES_PER_DAY) {
            return false;
        }

        $this->limiter->increment($name, self::DAY_SECONDS, $bytes);

        return true;
    }

    /**
     * Keeps the file the work writes to the path it is given, when that says it is whole; gives whether it did.
     *
     * @param  string  $linkId
     * @param  string  $fileId
     * @param  Closure(string): bool  $write
     * @return bool
     */
    public function keep(string $linkId, string $fileId, Closure $write): bool
    {
        $path = self::pathOf($linkId, $fileId);
        $unfinished = $path.self::UNFINISHED;

        $this->disk()->put($unfinished, '');

        if (! $write($this->disk()->path($unfinished))) {
            $this->disk()->delete($unfinished);

            return false;
        }

        $this->disk()->delete($path);

        return $this->disk()->move($unfinished, $path);
    }

    /**
     * Those of the files that are here, each as one sent with a message, under its own name.
     *
     * @param  string  $linkId
     * @param  list<LinkFile>  $files
     * @return list<UploadedFile>
     */
    public function allOf(string $linkId, array $files): array
    {
        $here = array_filter($files, fn (LinkFile $file): bool => $this->has($linkId, $file->id));

        return array_map(fn (LinkFile $file): UploadedFile => new UploadedFile(
            $this->disk()->path(self::pathOf($linkId, $file->id)),
            $file->name,
            test: true,
        ), array_values($here));
    }

    /**
     * Removes the files of the changes, once their messages are written.
     *
     * @param  string  $linkId
     * @param  list<ChangeData>  $changes
     */
    public function drop(string $linkId, array $changes): void
    {
        $files = array_merge(...array_map(LinkFile::listOf(...), $changes));

        $this->disk()->delete(array_map(
            static fn (LinkFile $file): string => self::pathOf($linkId, $file->id),
            $files,
        ));
    }

    /**
     * Removes what waited longer than a day, as its message never came.
     */
    public function dropOld(): void
    {
        $oldest = Carbon::now()->subDay()->getTimestamp();

        foreach ($this->disk()->allFiles() as $path) {
            if ($this->disk()->lastModified($path) < $oldest) {
                $this->disk()->delete($path);
            }
        }
    }

    /**
     * Where the file waits on the disk.
     */
    private static function pathOf(string $linkId, string $fileId): string
    {
        return "{$linkId}/{$fileId}";
    }

    /**
     * The disk the files wait on.
     */
    private function disk(): Filesystem
    {
        return $this->storage->disk(self::DISK);
    }
}
