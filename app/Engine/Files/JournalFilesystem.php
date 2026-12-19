<?php

declare(strict_types=1);

namespace App\Engine\Files;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
