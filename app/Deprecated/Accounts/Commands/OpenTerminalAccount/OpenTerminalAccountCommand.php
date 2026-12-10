<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\OpenTerminalAccount;

use App\Deprecated\Accounts\AccountCommand;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Finds the terminal account of a driver on a host, or makes it the first time the host runs a terminal session; only
 * the registration of a terminal session runs it.
 *
 * @extends AccountCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class OpenTerminalAccountCommand extends AccountCommand
{
    public function __construct(public DriverKey $driver, public string $label) {}
}
