<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

/**
 * The report of a run of the walks: the screens each script showed and how many moves were taken on them.
 */
final class ScreenReport
{
    /**
     * The file every process of the run adds its lines to.
     */
    private const string FILE = 'screen-walk-report.txt';

    /**
     * Adds the screens a walk of the script showed.
     *
     * @param  string  $script
     * @param  list<string>  $screens
     * @param  int  $moves
     * @return void
     */
    public static function add(string $script, array $screens, int $moves): void
    {
        $line = implode("\t", [$script, (string) $moves, ...array_unique($screens)])."\n";

        file_put_contents(self::path(), $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Forgets what earlier walks showed.
     */
    public static function clear(): void
    {
        file_put_contents(self::path(), '');
    }

    /**
     * The screens the walks showed and the moves they took, a line per script and one for their count.
     */
    public static function print(): string
    {
        $screens = [];
        $moves = [];

        foreach (file(self::path(), FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            [$script, $taken] = explode("\t", $line);

            $screens[$script] = [...$screens[$script] ?? [], ...array_slice(explode("\t", $line), 2)];

            $moves[$script] = ($moves[$script] ?? 0) + (int) $taken;
        }

        $lines = [];

        ksort($screens);

        foreach ($screens as $script => $shown) {
            $names = array_unique($shown);

            sort($names);

            $lines[] = "{$script}: ".count($names)." screens, {$moves[$script]} moves\n  ".implode(', ', $names);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Where the file stands.
     */
    private static function path(): string
    {
        return sys_get_temp_dir().'/'.self::FILE;
    }
}
