<?php

declare(strict_types=1);

namespace App\Engine\Files;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Filesystem\Filesystem;
use Override;
use SplFileObject;

/**
 * Laravel's filesystem with the reads and writes of bytes it lacks: the start or the end of a file, a compressed file
 * opened to read, and a stream written to a file up to a limit. The journal's code reaches files only through it.
 */
class JournalFilesystem extends Filesystem implements Contracts\JournalFilesystem
{
    /**
     * The bytes that finish a character whose first byte lies before the part read.
     */
    private const string BROKEN_START = '/^[\\x80-\\xBF]+/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startOf(string $path, int $bytes): string
    {
        return (string) new SplFileObject($path, 'rb')->fread($bytes);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endOf(string $path, int $bytes): string
    {
        $file = new SplFileObject($path, 'rb');

        $file->fseek(max(0, $file->getSize() - $bytes));

        return (string) $file->fread($bytes);
    }

    /**
     * The last text of the file, at most the limit in bytes and never half a character; none when there is no such file
     * or nothing in it.
     *
     * @param  string  $path
     * @param  int  $bytesLimit
     * @return Option<string>
     */
    public function textEndOf(string $path, int $bytesLimit): Option
    {
        if ($this->missing($path) || $this->size($path) === 0) {
            return None::create();
        }

        $end = $this->endOf($path, $bytesLimit);
        $whole = MatchRemover::remove(self::BROKEN_START, $end);

        return new Some(mb_scrub($whole, 'UTF-8'));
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
