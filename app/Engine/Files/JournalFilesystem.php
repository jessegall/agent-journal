<?php

declare(strict_types=1);

namespace App\Engine\Files;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Filesystem\Filesystem;
use League\Flysystem\UnableToReadFile;
use Override;
use SplFileObject;

/**
 * Laravel's filesystem with the reads and writes of bytes it lacks: the start of a file, the end of one an agent wrote, a
 * compressed file opened to read, and a stream written to a file up to a limit. The journal's code reaches files only through it.
 */
class JournalFilesystem extends Filesystem implements Contracts\JournalFilesystem
{
    /**
     * The bytes that finish a character whose first byte lies before the part read.
     */
    private const string BROKEN_START = '/^[\\x80-\\xBF]+/';

    /**
     * Where the system keeps each file this process opened, as a link to its real path.
     */
    private const string OPENED_FILES = '/proc/self/fd';

    /**
     * Opens a file to read its bytes, and a pipe in its place without waiting for a writer.
     */
    private const string READ_WITHOUT_WAIT = 'rbn';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startOf(string $path, int $bytes, int $offset = 0): string
    {
        $file = new SplFileObject($path, 'rb');

        if ($offset > 0 && $file->fseek($offset) !== 0) {
            throw UnableToReadFile::fromLocation($path);
        }

        return (string) $file->fread($bytes);
    }

    /**
     * The last text of a file in a folder others may write in, at most the limit in bytes and never half a character; none
     * when there is no such file, nothing in it, or when its path leads out of the folder.
     *
     * @param  string  $folder
     * @param  string  $name
     * @param  int  $bytesLimit
     * @return Option<string>
     */
    public function textEndIn(string $folder, string $name, int $bytesLimit): Option
    {
        foreach ($this->openIn($folder, $name) as $file) {
            $facts = self::factsOf($file, $folder);

            fseek($file, max(0, $facts['size'] - $bytesLimit));

            $end = (string) stream_get_contents($file, $bytesLimit);

            fclose($file);

            return Option::fromValue(MatchRemover::remove(self::BROKEN_START, $end))->map(mb_scrub(?, 'UTF-8'));
        }

        return None::create();
    }

    /**
     * When a file in a folder others may write in was last written, as a Unix timestamp; none when there is no such
     * file, nothing in it, or when its path leads out of the folder.
     *
     * @param  string  $folder
     * @param  string  $name
     * @return Option<int>
     */
    public function writtenAtIn(string $folder, string $name): Option
    {
        foreach ($this->openIn($folder, $name) as $file) {
            $facts = self::factsOf($file, $folder);

            fclose($file);

            if ($facts['size'] > 0) {
                return new Some($facts['mtime']);
            }
        }

        return None::create();
    }

    /**
     * The file of that name in a folder others may write in, opened to read; none when it is no file, or when a link in its
     * path leads out of the folder. What was opened is checked, not the path, as the path can change in between.
     *
     * @param  string  $folder
     * @param  string  $name
     * @return Option<resource>
     */
    private function openIn(string $folder, string $name): Option
    {
        $path = "{$folder}/{$name}";

        clearstatcache(true, $path);

        if (! $this->isFile($path)) {
            return None::create();
        }

        // The file may be gone or replaced since it was looked at.
        $file = @fopen($path, self::READ_WITHOUT_WAIT);

        if ($file === false) {
            return None::create();
        }

        if ($this->liesIn($folder, $file)) {
            return new Some($file);
        }

        fclose($file);

        return None::create();
    }

    /**
     * The size, the number, the disk and the last change of the opened file.
     *
     * @param  resource  $file
     * @param  string  $folder
     * @return array{dev: int, ino: int, size: int, mtime: int, ...}
     */
    private static function factsOf(mixed $file, string $folder): array
    {
        return fstat($file) ?: throw UnableToReadFile::fromLocation($folder);
    }

    /**
     * Whether the opened file lies in the folder, by the path the system itself keeps of every file it opened.
     *
     * @param  string  $folder
     * @param  resource  $file
     * @return bool
     */
    private function liesIn(string $folder, mixed $file): bool
    {
        $opened = self::factsOf($file, $folder);
        $root = realpath($folder).'/';

        foreach (scandir(self::OPENED_FILES) as $number) {
            $held = self::OPENED_FILES.'/'.$number;

            // PHP remembers where a link led, and the numbers are used again for other files.
            clearstatcache(true, $held);

            // Another thread may close a file of its own in between.
            $facts = @stat($held);
            $isSameFile = $facts !== false && $facts['ino'] === $opened['ino'] && $facts['dev'] === $opened['dev'];

            if ($isSameFile) {
                return str_starts_with((string) @readlink($held), $root);
            }
        }

        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function putEmpty(string $path): void
    {
        $this->put($path, contents: '');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openText(string $text)
    {
        $stream = Utils::tryFopen('php://temp', 'w+b');

        fwrite($stream, $text);

        rewind($stream);

        return $stream;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openCompressed(string $path): Option
    {
        $stream = gzopen($path, 'rb');

        return self::optionOf($stream);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeStream(string $path, mixed $source, int $bytesLimit): Option
    {
        $target = fopen($path, 'wb');

        if ($target === false) {
            return None::create();
        }

        $written = stream_copy_to_stream($source, $target, $bytesLimit);

        fclose($target);

        return self::optionOf($written);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linkTarget(string $path): Option
    {
        $target = readlink($path);

        return self::optionOf($target);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function touch(string $path): void
    {
        touch($path);
    }

    /**
     * The value PHP gave, or none when it gave false for a failure.
     *
     * @template T
     *
     * @param  T|false  $value
     * @return Option<T>
     */
    private static function optionOf(mixed $value): Option
    {
        if ($value === false) {
            return None::create();
        }

        return new Some($value);
    }
}
