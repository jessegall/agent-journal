<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Projects\Exceptions\StorageFormatRefused;

/**
 * The format this version of the journal keeps a project's files and an actor's scratch folder in; storage of a higher
 * format was made by a newer version, which this one neither uses nor deletes.
 */
final readonly class StorageFormat
{
    /**
     * The current.
     */
    public const int CURRENT = 1;

    /**
     * Refuses storage of a format this version does not know.
     */
    public static function assertKnown(int $format): void
    {
        if ($format > self::CURRENT) {
            throw StorageFormatRefused::newer();
        }
    }
}
