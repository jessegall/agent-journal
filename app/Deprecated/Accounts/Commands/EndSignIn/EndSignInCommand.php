<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\EndSignIn;

use App\Deprecated\Accounts\AccountCommand;
use App\Deprecated\Accounts\Enums\SignInStatus;

/**
 * Ends a sign-in without signing in, with the reason the user is shown. Only submitting a sign-in code, cancelling and
 * watching a sign-in run it.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class EndSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId, public SignInStatus $status, public string $reason) {}
}
