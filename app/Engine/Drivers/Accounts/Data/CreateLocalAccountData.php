<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Data;

use App\Engine\Data\CommandData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * What a local account is made with: the driver the user's own machine runs.
 */
final class CreateLocalAccountData extends CommandData
{
    public function __construct(
        public readonly AccountProvider $provider,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(AccountProvider $provider): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
