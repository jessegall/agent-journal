<?php

declare(strict_types=1);

namespace App\Projects;

use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The key a clone's host instruction is placed under, naming the import, its attempt and its delivery, so the
 * host's answer is told apart from every other run and leads back to its import.
 */
final readonly class ProjectImportRuns
{
    private const string PREFIX = 'project-import';

    public static function keyOf(string $importId, int $attempt, int $delivery): string
    {
        return self::PREFIX.":{$importId}:{$attempt}:{$delivery}";
    }

    /**
     * The import and attempt an instruction key names, none for a key of another run.
     *
     * @return Option<array{string, int}>
     */
    public static function importOf(string $key): Option
    {
        $parts = explode(':', $key);

        if (count($parts) !== 4 || $parts[0] !== self::PREFIX || ! ctype_digit($parts[2])) {
            return None::create();
        }

        return new Some([$parts[1], (int) $parts[2]]);
    }
}
