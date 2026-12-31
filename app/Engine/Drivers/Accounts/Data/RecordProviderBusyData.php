<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;

/**
 * Whether the provider keeps a turn waiting, or answers again.
 */
final class RecordProviderBusyData extends CommandData
{
    public function __construct(
        public readonly bool $isBusy,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(bool $isBusy): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
