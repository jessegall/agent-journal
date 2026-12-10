<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\CleanSignIn;

use App\Deprecated\Accounts\AccountCommand;

/**
 * A sign-in that ended has its login container and folders removed, and its credentials pruned once no account or
 * running session uses them; only the cleanup job runs it.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class CleanSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId) {}
}
