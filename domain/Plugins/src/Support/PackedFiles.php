<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

/**
 * The values a plugin container takes in environment variables.
 */
final readonly class PackedFiles
{
    /**
     * The most bytes the packed list may take, below what one environment variable holds.
     */
    public const int BYTES_LIMIT = 120_000;

    /**
     * The values as JSON, compressed with gzip and encoded as base64.
     *
     * @param  list<array{path: string, lines?: list<array{int, int}>}>|object  $files
     * @param  int  $jsonFlags
     * @return string
     */
    public static function of(array|object $files, int $jsonFlags = 0): string
    {
        $json = (string) json_encode($files, $jsonFlags);
        $compressed = (string) gzencode($json);

        return base64_encode($compressed);
    }

    /**
     * The packed list over as many variables as it takes, by their names, such as CHANGES_0 and CHANGES_1.
     *
     * @param  string  $name
     * @param  string  $packed
     * @return array<string, string>
     */
    public static function inPieces(string $name, string $packed): array
    {
        $pieces = str_split($packed, self::BYTES_LIMIT);
        $names = array_map(static fn (int $number): string => "{$name}_{$number}", array_keys($pieces));

        return array_combine($names, $pieces);
    }

    /**
     * Whether the packed list fits.
     */
    public static function fits(string $packed): bool
    {
        return strlen($packed) <= self::BYTES_LIMIT;
    }
}
