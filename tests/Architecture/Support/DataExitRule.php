<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The faults a value class can have by where its values go, in the words the rule and its fixtures share.
 */
final readonly class DataExitRule
{
    /**
     * The fault of a value class that extends one base and needs another.
     */
    public static function wrongBase(string $type, string $base, string $needed): string
    {
        return "{$type}: {$base} -> {$needed}";
    }

    /**
     * The fault of a Dto named as Data, with the name it takes.
     */
    public static function namedData(string $type): string
    {
        $name = substr($type, 0, -4);

        return "{$type}: named Data -> {$name}";
    }
}
