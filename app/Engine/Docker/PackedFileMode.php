<?php

declare(strict_types=1);

namespace App\Engine\Docker;

/**
 * The rights a file of a build's context has in the archive Docker gets, whatever rights it has on disk.
 */
final readonly class PackedFileMode
{
    private const int ALL_RIGHTS = 0o777;

    private const int EVERYBODY_READS = 0o444;

    private const int EVERYBODY_RUNS = 0o111;

    private const int OWNER_RUNS = 0o100;

    /**
     * Everybody may read it, and everybody may run it when its owner may.
     */
    public static function of(int $permissions): int
    {
        $mode = $permissions & self::ALL_RIGHTS | self::EVERYBODY_READS;

        if (($permissions & self::OWNER_RUNS) === 0) {
            return $mode;
        }

        return $mode | self::EVERYBODY_RUNS;
    }
}
