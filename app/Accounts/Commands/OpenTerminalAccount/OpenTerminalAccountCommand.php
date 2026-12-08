<?php

declare(strict_types=1);

namespace App\Accounts\Commands\OpenTerminalAccount;

use App\Support\Data\RecordIdentity;
use App\Accounts\AccountCommand;
use App\Accounts\Models\Account;
use App\Bus\Attributes\HandledBy;
use App\Drivers\DriverKey;

/**
 * Finds the terminal account of a driver on a host, or makes it the first time the host runs a terminal session; only
 * the registration of a terminal session runs it.
 *
 * @extends AccountCommand<RecordIdentity>
 */
#[HandledBy(OpenTerminalAccountHandler::class)]
final readonly class OpenTerminalAccountCommand extends AccountCommand
{
    public function __construct(public DriverKey $driver, public string $label) {}
}
