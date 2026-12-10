<?php

declare(strict_types=1);

namespace App\Accounts\Commands\EndSignIn;

use App\Accounts\AccountCommand;
use App\Accounts\Enums\SignInStatus;
use App\Bus\Attributes\HandledBy;

/**
 * Ends a sign-in without signing in, with the reason the user is shown. Only submitting a sign-in code, cancelling and
 * watching a sign-in run it.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(EndSignInHandler::class)]
final readonly class EndSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId, public SignInStatus $status, public string $reason) {}
}
