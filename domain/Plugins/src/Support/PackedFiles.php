<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

/**
 * The files a check is given, packed small enough for one environment variable of its container.
 */
final readonly class PackedFiles
{
    /**
     * The most bytes the packed list may take, below what one environment variable holds.
     */
    private const int BYTES_LIMIT = 120_000;

    /**
     * The list as JSON, packed with gzip and base64.
     *
     * @param  list<array{path: string, lines?: list<array{int, int}>}>  $files
     * @return string
     */
    public static function of(array $files): string
    {
        return base64_encode((string) gzencode((string) json_encode($files)));
    }

    /**
     * Whether the packed list fits.
     */
    public static function fits(string $packed): bool
    {
        return strlen($packed) <= self::BYTES_LIMIT;
    }
}
