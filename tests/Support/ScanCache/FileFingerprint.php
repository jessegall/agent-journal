<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * The one place a file's content is hashed, for every cache of the scans and the refactor tools: a fingerprint is the
 * sha1 of the code alone, so the same code has the same fingerprint in every checkout, container and process.
 */
final class FileFingerprint
{
    /**
     * @param  string  $code
     * @return string
     */
    public static function of(string $code): string
    {
        return sha1($code);
    }

    /**
     * The fingerprint of one file: its path relative to its checkout and its content, so two files with the same code
     * keep their own.
     */
    public static function ofFileCode(string $path, string $code): string
    {
        $relative = FactCache::checkoutPathOf($path);

        return self::of($relative."\n".$code);
    }

    /**
     * The fingerprint of a file's content as it is on disk.
     */
    public static function ofFile(string $path): string
    {
        return self::of(ParsedFile::fromPath($path)->code);
    }

    /**
     * One fingerprint of several values in a steady order, such as a rule's key with the fingerprints it rests on.
     *
     * @param  list<string>  $segments
     * @return string
     */
    public static function combined(array $segments): string
    {
        return sha1(implode("\0", $segments));
    }
}
