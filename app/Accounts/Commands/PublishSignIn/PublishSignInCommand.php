<?php

declare(strict_types=1);

namespace App\Accounts\Commands\PublishSignIn;

use App\Accounts\AccountCommand;
use App\Bus\Attributes\HandledBy;

/**
 * Signs a sign-in's account in with the login it staged: the saved account a sign-in again is for, or a new account
 * named after the method; the sign-in completes with it. Only submitting a sign-in code and watching a sign-in run it.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(PublishSignInHandler::class)]
final readonly class PublishSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId) {}
}
