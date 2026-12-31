<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * How long each part of a walk took in this process, by part: file reads, fact cache reads and writes, tree parses,
 * cached tree reads and each rule's collect, so a run shows where its time goes.
 */
final class WalkTimer
{
    /**
     * @var array<string, float>
     */
    private static array $seconds = [];

    /**
     * @var array<string, int>
     */
    private static array $counts = [];

    private static float $sharedSeconds = 0.0;

    /**
     * @param  string  $segment
     * @param  float  $started
     * @return void
     */
    public static function add(string $segment, float $started): void
    {
        self::$seconds[$segment] = (self::$seconds[$segment] ?? 0.0) + microtime(true) - $started;
        self::$counts[$segment] = (self::$counts[$segment] ?? 0) + 1;
    }

    /**
     * Adds a part that every rule reading the file profits from, such as its tree, so it is told apart from the rule
     * that happened to ask first.
     */
    public static function shared(string $segment, float $started): void
    {
        self::$sharedSeconds += microtime(true) - $started;

        self::add($segment, $started);
    }

    /**
     * How long the shared parts of this process took so far.
     */
    public static function sharedSeconds(): float
    {
        return self::$sharedSeconds;
    }

    /**
     * One line per part, the slowest first, as "12.3s  part (count)".
     *
     * @param  int  $limit
     * @return list<string>
     */
    public static function lines(int $limit): array
    {
        $seconds = self::$seconds;

        arsort($seconds);

        $lines = [];

        foreach (array_slice($seconds, 0, $limit, true) as $segment => $total) {
            $lines[] = sprintf('%7.2fs  %s (%d)', $total, $segment, self::$counts[$segment]);
        }

        return $lines;
    }
}
