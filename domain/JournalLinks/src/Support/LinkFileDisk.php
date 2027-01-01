<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Files\FileSizeLimit;
use Closure;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Dto\LinkFile;
use Domain\JournalLinks\Jobs\DropUnclaimedLinkFile;
use Illuminate\Cache\RateLimiter;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Keeps the files of other journals that came in before the message they belong to. Each waits under its link and its id over
 * there, until that message is written here.
 */
#[Scoped]
final readonly class LinkFileDisk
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

    public function __construct(
        private FilesystemManager $storage,
        private RateLimiter $limiter,
        private Dispatcher $jobs,
    ) {}

    /**
     * Whether the file is here already.
     */
    public function has(string $linkId, string $fileId): bool
    {
        return $this->disk()->exists(self::pathOf($linkId, $fileId));
    }

    /**
     * Counts the bytes of a file that wants to come in, and gives whether the link may bring them today.
     */
    public function isBelowDailyLimit(string $linkId, int $bytes): bool
    {
        $name = "journal-link:{$linkId}:file-bytes";

        if ($bytes > FileSizeLimit::BYTE_LIMIT || $this->limiter->attempts($name) + $bytes > self::BYTES_PER_DAY) {
            return false;
        }

        $this->limiter->increment($name, self::DAY_SECONDS, $bytes);

        return true;
    }

    /**
     * Keeps the file the work writes to the path it is given, when that finds it whole; gives whether it did.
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

        if (! $this->disk()->move($unfinished, $path)) {
            return false;
        }

        $drop = new DropUnclaimedLinkFile($linkId, $fileId)->delay(self::DAY_SECONDS + 1);

        $this->jobs->dispatch($drop);

        return true;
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

        return array_map($this->uploadOf($linkId, ?), array_values($here));
    }

    /**
     * The file as one sent with a message, under its own name.
     */
    private function uploadOf(string $linkId, LinkFile $file): UploadedFile
    {
        $path = $this->disk()->path(self::pathOf($linkId, $file->id));

        return new UploadedFile($path, $file->name, test: true);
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

        $paths = array_map(static fn (LinkFile $file): string => self::pathOf($linkId, $file->id), $files);

        $this->disk()->delete($paths);
    }

    /**
     * Removes what waited longer than a day, as its message never came.
     */
    public function dropOld(): void
    {
        array_map($this->dropWhenOld(...), $this->disk()->allFiles());
    }

    /**
     * Removes the file when it is still here and waited longer than a day.
     */
    public function dropOldFile(string $linkId, string $fileId): void
    {
        if ($this->has($linkId, $fileId)) {
            $this->dropWhenOld(self::pathOf($linkId, $fileId));
        }
    }

    /**
     * Removes the file at the path when it waited longer than a day.
     */
    private function dropWhenOld(string $path): void
    {
        if ($this->disk()->lastModified($path) < Carbon::now()->subDay()->getTimestamp()) {
            $this->disk()->delete($path);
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
