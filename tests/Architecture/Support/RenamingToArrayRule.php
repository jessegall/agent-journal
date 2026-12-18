<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Validators\CodeStyle\RenamingToArrayScan;

/**
 * A value class renames its output with #[MapOutputName] and lets Spatie unwrap its enums; a toArray() written only to
 * rename or unwrap is listed.
 */
final class RenamingToArrayRule
{
    /**
     * Each value class under these folders with such a toArray(), as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        return ValueClassFindingReader::locationsIn(RenamingToArrayScan::class, $folders);
    }
}
