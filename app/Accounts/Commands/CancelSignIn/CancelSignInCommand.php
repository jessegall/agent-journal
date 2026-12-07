<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner gives a sign-in up; its container and folders go with it.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(CancelSignInHandler::class)]
#[Authorize(AccountPolicy::class, AccessType::Create)]
final readonly class CancelSignInCommand extends AccountCommand
{
    public function __construct(public string $attemptId) {}
}
