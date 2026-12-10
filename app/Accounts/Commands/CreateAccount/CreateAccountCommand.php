<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CreateAccount;

use App\Accounts\AccountCommand;
use App\Accounts\Enums\SignInMethod;
use App\Bus\Attributes\HandledBy;
use App\Drivers\DriverKey;
use App\Support\Data\RecordIdentity;

/**
 * Makes a driver's account under its label, signed in by the method given. Only a sign-in that signs a new account in
 * and the first terminal session of a host run it. Answers the account.
 *
 * @extends AccountCommand<RecordIdentity>
 */
#[HandledBy(CreateAccountHandler::class)]
final readonly class CreateAccountCommand extends AccountCommand
{
    public function __construct(public DriverKey $driver, public SignInMethod $method, public string $label) {}
}
