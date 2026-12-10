<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\CancelSignIn;

use App\Deprecated\Accounts\AccountCommand;

/**
 * The owner gives a sign-in up; its container and folders go with it.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class CancelSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId) {}
}
