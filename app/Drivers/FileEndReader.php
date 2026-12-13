<?php

declare(strict_types=1);

namespace App\Drivers;

use Illuminate\Filesystem\Filesystem;
use SplFileObject;

/**
 * Reads the end of a file, so a large file is never read whole.
 */
final readonly class FileEndReader
{
    /**
     * The bytes that finish a character whose first byte lies before the part read.
     */
    private const string BROKEN_START = '/^[\\x80-\\xBF]+/';

    public function __construct(private Filesystem $files) {}

    /**
     * The file's last bytes, at most the limit and never half a character; empty when there is no such file.
     */
    public function read(string $path, int $bytesLimit): string
    {
        if ($this->holdsNothing($path)) {
            return '';
        }

        $file = new SplFileObject($path);
        $start = max(0, $file->getSize() - $bytesLimit);

        $file->fseek($start);

        $end = (string) $file->fread($bytesLimit);
        $whole = preg_replace(self::BROKEN_START, '', $end);

        return mb_scrub((string) $whole, 'UTF-8');
    }

    /**
     * Whether there is no such file, or nothing in it.
     */
    private function holdsNothing(string $path): bool
    {
        return $this->files->missing($path) || $this->files->size($path) === 0;
    }
}
