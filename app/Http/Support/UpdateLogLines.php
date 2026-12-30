<?php

declare(strict_types=1);

namespace App\Http\Support;

/**
 * The lines of the log of an update.
 */
final readonly class UpdateLogLines
{
    /**
     * Each line of the log; none for an empty log.
     *
     * @return list<string>
     */
    public static function of(string $log): array
    {
        $text = rtrim($log);

        return $text === '' ? [] : explode("\n", $text);
    }
}
