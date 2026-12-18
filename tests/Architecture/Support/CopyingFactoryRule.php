<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Validators\Architecture\CopyingFactoryScan;

/**
 * A value class is hydrated from its source by Spatie, renamed with #[MapInputName]; a fromX() factory that only
 * copies the source's fields one by one is listed.
 */
final class CopyingFactoryRule
{
    /**
     * Each value class under these folders with such a factory, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        return ValueClassFindingReader::locationsIn(CopyingFactoryScan::class, $folders);
    }
}
