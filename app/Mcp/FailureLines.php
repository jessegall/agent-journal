<?php

declare(strict_types=1);

namespace App\Mcp;

/**
 * Picks the lines of a test run's output that show what failed, whatever program ran the tests.
 */
final class FailureLines
{
    /**
     * The words and signs a test program marks a failure with.
     */
    private const string FAILURE = '/fail|error|exception|assert|panicked|not ok|✘|✗|✖|⨯/iu';

    /**
     * How many lines after a marked one belong to it.
     */
    private const int FOLLOWING = 3;

    /**
     * The most lines given.
     */
    private const int LINES_LIMIT = 40;

    /**
     * The marked lines with those right after them, in their order.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    public static function in(array $lines): array
    {
        $picked = [];
        $left = 0;

        foreach ($lines as $line) {
            if (preg_match(self::FAILURE, $line) === 1) {
                $left = self::FOLLOWING + 1;
            }

            if ($left > 0 && filled($line)) {
                $picked[] = $line;
            }

            $left--;
        }

        return array_slice($picked, 0, self::LINES_LIMIT);
    }
}
