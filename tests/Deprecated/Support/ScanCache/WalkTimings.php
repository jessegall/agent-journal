<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\ScanCache;

/**
 * How long each part of a walk took in this process, by part: file reads, fact cache reads and writes, tree parses,
 * cached tree reads and each rule's collect, so a run shows where its time goes.
 */
final class WalkTimings
{
    /**
     * @var array<string, float>
     */
    private static array $seconds = [];

    /**
     * @var array<string, int>
     */
    private static array $counts = [];

    public static function add(string $part, float $started): void
    {
        self::$seconds[$part] = (self::$seconds[$part] ?? 0.0) + microtime(true) - $started;
        self::$counts[$part] = (self::$counts[$part] ?? 0) + 1;
    }

    /**
     * One line per part, the slowest first, as "12.3s  part (count)".
     *
     * @return list<string>
     */
    public static function lines(int $limit): array
    {
        $seconds = self::$seconds;
        arsort($seconds);
        $lines = [];

        foreach (array_slice($seconds, 0, $limit, true) as $part => $total) {
            $lines[] = sprintf('%7.2fs  %s (%d)', $total, $part, self::$counts[$part]);
        }

        return $lines;
    }
}
