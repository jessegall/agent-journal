<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;

/**
 * The owner gives a sign-in up; its container and folders go with it.
 *
 * @extends AccountCommand<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Create)]
final readonly class CancelSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId) {}
}
