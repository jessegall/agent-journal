<?php

declare(strict_types=1);

namespace App\Engine\Shell;

/**
 * The answer a driver gives a shell command it moved to the background: the command goes on, it did not end.
 */
final readonly class BackgroundedAnswer
{
    /**
     * The words a driver answers with when it moves a shell command to the background.
     */
    private const array MARKS = ['moved to the background', 'running in background with ID'];

    /**
     * Whether the answer says the command went on in the background.
     */
    public static function isIn(string $answer): bool
    {
        foreach (self::MARKS as $mark) {
            if (str_contains($answer, $mark)) {
                return true;
            }
        }

        return false;
    }
}
