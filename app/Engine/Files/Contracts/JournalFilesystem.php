<?php

declare(strict_types=1);

namespace App\Engine\Files\Contracts;

use App\Engine\Files;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Bind;

/**
 * Laravel's filesystem with the reads and writes of bytes it lacks: the start of a file, a compressed file opened to read,
 * and a stream written to a file up to a limit. The journal's code reaches files only through it.
 */
#[Bind(Files\JournalFilesystem::class)]
interface JournalFilesystem
{
    /**
     * The bytes from the given offset; fewer when the file ends earlier.
     *
     * @param  string  $path
     * @param  int  $bytes
     * @param  int  $offset
     * @return string
     */
    public function startOf(string $path, int $bytes, int $offset = 0): string;

    /**
     * Writes the file with nothing in it, emptying the one that is there.
     */
    public function putEmpty(string $path): void;

    /**
     * The text held in memory as a stream, opened to be read from its start.
     *
     * @param  string  $text
     * @return resource
     */
    public function openText(string $text);

    /**
     * The gzip-compressed file opened to read its plain bytes; none when it cannot be opened.
     *
     * @param  string  $path
     * @return Option<resource>
     */
    public function openCompressed(string $path): Option;

    /**
     * Writes the stream to the file, at most the bytes given, and gives back how many it wrote; none when the file
     * cannot be written.
     *
     * @param  string  $path
     * @param  resource  $source
     * @param  int  $bytesLimit
     * @return Option<int>
     */
    public function writeStream(string $path, mixed $source, int $bytesLimit): Option;

    /**
     * Where the link at the path points; none when it is no link.
     *
     * @param  string  $path
     * @return Option<string>
     */
    public function linkTarget(string $path): Option;

    /**
     * Gives the file or folder at the path the time of now, as if it was just written.
     */
    public function touch(string $path): void;
}
