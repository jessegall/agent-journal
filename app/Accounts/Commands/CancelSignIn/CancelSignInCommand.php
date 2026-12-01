<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AccountPolicy;
use App\Support\Command;

/**
 * The owner gives a sign-in up; its container and folders go with it.
 *
 * @extends Command<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Create)]
final readonly class CancelSignInCommand extends Command
{
    public function __construct(public string $attemptId) {}
}
