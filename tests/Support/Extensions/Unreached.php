<?php

declare(strict_types=1);

namespace Tests\Support\Extensions;

/**
 * What the walk over an extension could not reach, gathered in a file of the run so the end can name it.
 */
final class Unreached
{
    /**
     * The variable that names the file.
     */
    public const string FILE = 'JOURNAL_UNREACHED_FILE';

    /**
     * Notes what could not be reached, with why.
     */
    public static function note(string $subject, string $why): void
    {
        $file = (string) getenv(self::FILE);

        if ($file !== '') {
            file_put_contents($file, "{$subject}: {$why}\n", FILE_APPEND | LOCK_EX);
        }
    }
}
