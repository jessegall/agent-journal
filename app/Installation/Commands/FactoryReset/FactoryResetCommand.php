<?php

declare(strict_types=1);

namespace App\Installation\Commands\FactoryReset;

use App\Installation\InstallationCommand;

/**
 * Requests a factory reset that keeps the signed-in account.
 *
 * @extends InstallationCommand<null>
 *
 * @deprecated
 */
final readonly class FactoryResetCommand extends InstallationCommand
{
}
