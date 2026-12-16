<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use SplFileObject;

/**
 * Reads the first bytes of a file, which say what it is.
 */
final class FileStart
{
    /**
     * The first bytes of the file; fewer when it is shorter.
     *
     * @param  string  $path
     * @param  int<1, max>  $bytes
     * @return string
     */
    public static function read(string $path, int $bytes): string
    {
        return (string) new SplFileObject($path, 'rb')->fread($bytes);
    }
}
