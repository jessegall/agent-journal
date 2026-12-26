<?php

declare(strict_types=1);

namespace Tests\Support\LeftPrograms;

/**
 * The programs tests started that still run. Each test run puts a mark with its own process id in its environment, and
 * every program started from a test inherits it, also one that leaves its parent behind.
 */
final class LeftPrograms
{
    /**
     * The name of the mark in the environment.
     */
    public const string MARK = 'JOURNAL_TEST_RUN';

    /**
     * How often, and how many microseconds apart, it looks whether an ended program is gone.
     */
    private const int MOST_LOOKS = 200;

    private const int LOOK_MICROSECONDS = 2_000;

    /**
     * How often the environment of a program that shows none is read.
     */
    private const int MOST_ENVIRONMENT_LOOKS = 5;

    /**
     * Marks everything this run starts from now on, and ends what a run left that was cut off itself.
     */
    public static function mark(): void
    {
        self::endWhere(static fn (string $run): bool => $run !== '' && ! is_dir("/proc/{$run}"));

        $run = (string) getmypid();

        putenv(self::MARK."={$run}");
        $_ENV[self::MARK] = $run;
        $_SERVER[self::MARK] = $run;
    }

    /**
     * Ends every program this run started that still runs, and gives how many there were.
     */
    public static function end(): int
    {
        $own = (string) getmypid();

        return self::endWhere(static fn (string $run): bool => $run === $own);
    }

    /**
     * Ends the programs whose mark names a run the check accepts; this process itself never goes.
     *
     * @param  callable(string): bool  $isEnded
     * @return int
     */
    private static function endWhere(callable $isEnded): int
    {
        $ended = [];

        foreach (glob('/proc/[0-9]*', GLOB_ONLYDIR) ?: [] as $folder) {
            $id = (int) basename($folder);

            if ($id !== getmypid() && $isEnded(self::runOf($folder)) && posix_kill($id, SIGKILL)) {
                $ended[] = $folder;
            }
        }

        self::awaitEndOf($ended);

        return count($ended);
    }

    /**
     * Waits until the programs are gone, which takes a kill a moment.
     *
     * @param  list<string>  $folders
     */
    private static function awaitEndOf(array $folders): void
    {
        for ($looks = 0; $looks < self::MOST_LOOKS; $looks++) {
            if (array_all($folders, self::isGone(...))) {
                return;
            }

            usleep(self::LOOK_MICROSECONDS);
        }
    }

    /**
     * Whether the program ended; one that nobody waited for stays in the list, marked with a Z.
     */
    private static function isGone(string $folder): bool
    {
        $status = (string) @file_get_contents("{$folder}/stat");

        return $status === '' || str_contains($status, ') Z ');
    }

    /**
     * The run that started the program, from its mark; blank for a program without one, or one that just ended.
     */
    private static function runOf(string $folder): string
    {
        $environment = self::environmentOf($folder);

        if (preg_match('/(?:^|\0)'.self::MARK.'=(\d+)/', $environment, $match) !== 1) {
            return '';
        }

        return $match[1];
    }

    /**
     * The environment of the program; blank for one that ended. It shows none for a moment while another program takes its
     * place, so then it is read again.
     */
    private static function environmentOf(string $folder): string
    {
        $environment = '';

        for ($looks = 0; $looks < self::MOST_ENVIRONMENT_LOOKS && $environment === ''; $looks++) {
            if ($looks > 0) {
                usleep(self::LOOK_MICROSECONDS);
            }

            if (self::isGone($folder) || ! is_readable("{$folder}/environ")) {
                return '';
            }

            $environment = (string) @file_get_contents("{$folder}/environ");
        }

        return $environment;
    }
}
