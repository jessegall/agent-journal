<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Casts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use Override;

/**
 * Turns a stored model name into the model of the provider the row's driver runs, and back, for a model column.
 *
 * @extends DriverOptionCast<DriverModel>
 */
final readonly class DriverModelCast extends DriverOptionCast
{
    #[Override]
    protected function optionOf(AccountProvider $provider, string $name): DriverModel
    {
        return $provider->models()->modelOf($name);
    }
}
