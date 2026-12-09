<?php

declare(strict_types=1);

namespace App\Accounts\Commands\OpenSignInAttempt;

use App\Accounts\AccountCommand;
use App\Accounts\Enums\SignInMethod;
use App\Bus\Attributes\HandledBy;
use App\Drivers\DriverKey;
use App\Support\Data\RecordIdentity;

/**
 * Opens a sign-in of the driver by the method, for the saved account or a new one, or gives back the one still running;
 * only starting a sign-in and signing an account in again run it.
 *
 * @extends AccountCommand<RecordIdentity>
 */
#[HandledBy(OpenSignInAttemptHandler::class)]
final readonly class OpenSignInAttemptCommand extends AccountCommand
{
    public function __construct(
        public DriverKey $driver,
        public SignInMethod $method,
        public string|null $accountId = null,
    ) {}
}
