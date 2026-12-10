<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\OpenSignInAttempt;

use App\Deprecated\Accounts\AccountCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Opens a sign-in of the driver by the method, for the saved account or a new one, or gives back the one still running;
 * only starting a sign-in and signing an account in again run it.
 *
 * @extends AccountCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class OpenSignInAttemptCommand extends AccountCommand
{
    public function __construct(
        public DriverKey $driver,
        public SignInMethod $method,
        public string|null $accountId = null,
    ) {}
}
