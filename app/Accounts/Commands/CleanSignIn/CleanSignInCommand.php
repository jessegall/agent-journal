<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CleanSignIn;

use App\Accounts\AccountCommand;
use App\Bus\Attributes\HandledBy;

/**
 * A sign-in that ended has its login container and folders removed, and its credentials pruned once no account or
 * running session uses them; only the cleanup job runs it.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(CleanSignInHandler::class)]
final readonly class CleanSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId) {}
}
