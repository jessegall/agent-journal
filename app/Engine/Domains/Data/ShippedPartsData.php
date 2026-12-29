<?php

declare(strict_types=1);

namespace App\Engine\Domains\Data;

use App\Engine\Data\CommandData;

/**
 * The parts of a shipped record a user acts on.
 */
final class ShippedPartsData extends CommandData
{
    /**
     * @param  list<string>  $parts
     */
    public function __construct(
        public readonly array $parts,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $parts
     * @return static
     */
    public static function new(array $parts): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
