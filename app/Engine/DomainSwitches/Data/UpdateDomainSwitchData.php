<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Data;

use App\Engine\Data\CommandData;

/**
 * Whether a domain is switched on or off.
 */
final class UpdateDomainSwitchData extends CommandData
{
    public function __construct(
        public readonly bool $isOn,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(bool $isOn): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
