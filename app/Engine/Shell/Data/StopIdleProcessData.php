<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;

/**
 * For how many minutes a background process used no processor time and printed nothing.
 */
final class StopIdleProcessData extends CommandData
{
    public function __construct(public readonly int $idleMinutes) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $idleMinutes): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
