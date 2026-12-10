<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\CreateAccount;

use App\Deprecated\Accounts\AccountCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Makes a driver's account under its label, signed in by the method given. Only a sign-in that signs a new account in
 * and the first terminal session of a host run it. Answers the account.
 *
 * @extends AccountCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class CreateAccountCommand extends AccountCommand
{
    public function __construct(public DriverKey $driver, public SignInMethod $method, public string $label) {}
}
