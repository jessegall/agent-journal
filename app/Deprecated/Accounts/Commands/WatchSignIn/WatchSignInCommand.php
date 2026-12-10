<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\WatchSignIn;

use App\Deprecated\Accounts\AccountCommand;

/**
 * The queue worker looks at a sign-in once; the answer is whether it still needs watching.
 *
 * @extends AccountCommand<bool>
 *
 * @deprecated
 */
final readonly class WatchSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId, public string|null $containerId = null) {}
}
