<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Exceptions\IncompleteDockerReply;
use Generator;
use Illuminate\Support\Str;
use Psr\Http\Message\StreamInterface;

/**
 * Lists what a tar archive of Docker holds: each entry's name, type, rights, owner, group, link and the digest of its
 * bytes, without the times. The archive is read a piece at a time, so its size takes no memory.
 */
final readonly class TarListing
{
    private const int BLOCK = 512;

    private const int PIECE = 1024 * 1024;

    /**
     * The most bytes an extended header may hold.
     */
    private const int EXTENDED_LIMIT = 64 * 1024;

    /**
     * One line per entry, sorted by name.
     *
     * @param  StreamInterface  $archive
     * @return list<string>
     *
     * @throws IncompleteDockerReply
     */
    public static function of(StreamInterface $archive): array
    {
        $lines = iterator_to_array(self::entriesOf($archive), preserve_keys: false);

        sort($lines);

        return $lines;
    }

    /**
     * The line of the first entry, which is what was asked for itself; the archive may end after it.
     *
     * @param  StreamInterface  $archive
     * @return string
     *
     * @throws IncompleteDockerReply
     */
    public static function firstOf(StreamInterface $archive): string
    {
        foreach (self::entriesOf($archive) as $line) {
            return $line;
        }

        throw IncompleteDockerReply::archive();
    }

    /**
     * The line of each entry, in the order the archive holds them.
     *
     * @param  StreamInterface  $archive
     * @return Generator<int, string>
     */
    private static function entriesOf(StreamInterface $archive): Generator
    {
        $extended = [];

        while (true) {
            $header = self::upTo($archive, self::BLOCK);

            if (blank(trim($header, "\0"))) {
                break;
            }

            if (strlen($header) < self::BLOCK) {
                throw IncompleteDockerReply::archive();
            }

            $size = (int) octdec(trim(substr($header, 124, 12), "\0 "));
            $type = $header[156];

            if ($type === 'x') {
                $extended = self::extendedRecordsOf($archive, $size);

                continue;
            }

            $name = $extended['path'] ?? self::nameIn($header);
            $link = $extended['linkpath'] ?? self::textAt($header, 157, 100);
            $mode = octdec(trim(substr($header, 100, 8), "\0 "));
            $user = octdec(trim(substr($header, 108, 8), "\0 "));
            $group = octdec(trim(substr($header, 116, 8), "\0 "));
            $digest = self::digestOf($archive, $size);

            yield rtrim($name, '/')." {$type} {$mode} {$user} {$group} {$link} {$digest}";

            $extended = [];
        }
    }

    /**
     * The digest of the next bytes of an entry, read past the block they end in.
     */
    private static function digestOf(StreamInterface $archive, int $size): string
    {
        $hash = hash_init('sha256');

        for ($left = $size; $left > 0; $left -= strlen($piece)) {
            $piece = self::exactly($archive, min($left, self::PIECE));

            hash_update($hash, $piece);
        }

        self::exactly($archive, self::paddingOf($size));

        return hash_final($hash);
    }

    /**
     * The values of an extended header of the size, by their names.
     *
     * @param  StreamInterface  $archive
     * @param  int  $size
     * @return array<string, string>
     */
    private static function extendedRecordsOf(StreamInterface $archive, int $size): array
    {
        if ($size > self::EXTENDED_LIMIT) {
            throw IncompleteDockerReply::archive();
        }

        $bytes = self::exactly($archive, $size);

        self::exactly($archive, self::paddingOf($size));

        return self::recordsOf($bytes);
    }

    /**
     * How many bytes fill the last block of an entry of the size.
     */
    private static function paddingOf(int $size): int
    {
        return (self::BLOCK - $size % self::BLOCK) % self::BLOCK;
    }

    /**
     * The next bytes, all of them; an archive that ends before them is not complete.
     */
    private static function exactly(StreamInterface $archive, int $length): string
    {
        $bytes = self::upTo($archive, $length);

        if (strlen($bytes) < $length) {
            throw IncompleteDockerReply::archive();
        }

        return $bytes;
    }

    /**
     * The next bytes, fewer only where the archive ends.
     */
    private static function upTo(StreamInterface $archive, int $length): string
    {
        $pieces = [];

        for ($left = $length; $left > 0 && ! $archive->eof(); $left -= strlen($piece)) {
            $piece = $archive->read($left);

            $pieces[] = $piece;
        }

        return implode($pieces);
    }

    /**
     * The name of the entry, with the prefix a long one is split into.
     */
    private static function nameIn(string $header): string
    {
        $name = self::textAt($header, 0, 100);
        $prefix = self::textAt($header, 345, 155);

        if (blank($prefix)) {
            return $name;
        }

        return "{$prefix}/{$name}";
    }

    /**
     * The text of a header field, up to its first empty byte.
     */
    private static function textAt(string $header, int $start, int $length): string
    {
        return explode("\0", substr($header, $start, $length))[0];
    }

    /**
     * The values of an extended header, by their names.
     *
     * @param  string  $bytes
     * @return array<string, string>
     */
    private static function recordsOf(string $bytes): array
    {
        $records = [];

        // Each record begins with its own length, and its value may hold any byte, a line break included.
        for ($at = 0; $at < strlen($bytes); $at += $length) {
            $record = substr($bytes, $at);
            $length = (int) $record;
            $start = strlen("{$length} ");

            if ($length <= $start || $length > strlen($record)) {
                throw IncompleteDockerReply::archive();
            }

            $field = substr($record, $start, $length - $start - 1);

            $records[Str::before($field, '=')] = Str::after($field, '=');
        }

        return $records;
    }
}
