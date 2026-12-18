<?php

declare(strict_types=1);

namespace App\Engine\Files;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;
use SplFileObject;

/**
 * Laravel's filesystem with the reads and writes of bytes it lacks: the start or the end of a file, a compressed file
 * opened to read, and a stream written to a file up to a limit. The journal's code reaches files only through it.
 */
class JournalFilesystem extends Filesystem
{
    /**
     * The first bytes of the file; fewer when it is shorter.
     *
     * @param  string  $path
     * @param  int  $bytes
     * @return string
     */
    public function startOf(string $path, int $bytes): string
    {
        return (string) new SplFileObject($path, 'rb')->fread($bytes);
    }

    /**
     * The last bytes of the file, at most the limit.
     *
     * @param  string  $path
     * @param  int  $bytes
     * @return string
     */
    public function endOf(string $path, int $bytes): string
    {
        $file = new SplFileObject($path, 'rb');

        $file->fseek(max(0, $file->getSize() - $bytes));

        return (string) $file->fread($bytes);
    }

    /**
     * The gzip-compressed file opened to read its plain bytes; none when it cannot be opened.
     *
     * @param  string  $path
     * @return Option<resource>
     */
    public function openCompressed(string $path): Option
    {
        $stream = gzopen($path, 'rb');

        return self::optionOf($stream);
    }

    /**
     * Writes the stream to the file, at most the bytes given, and gives back how many it wrote; none when the file
     * cannot be written.
     *
     * @param  string  $path
     * @param  resource  $source
     * @param  int  $bytesLimit
     * @return Option<int>
     */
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
     * Where the link at the path points; none when it is no link.
     *
     * @param  string  $path
     * @return Option<string>
     */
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
