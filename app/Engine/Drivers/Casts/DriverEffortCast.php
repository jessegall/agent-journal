<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use Override;

/**
 * Turns a stored effort name into the effort of the provider the row's driver runs, and back, for a model column.
 *
 * @extends DriverOptionCast<DriverEffort>
 */
final readonly class DriverEffortCast extends DriverOptionCast
{
    #[Override]
    protected function optionOf(AccountProvider $provider, string $name): DriverEffort
    {
        return $provider->models()->effortOf($name);
    }
}
