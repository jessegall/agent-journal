<?php

declare(strict_types=1);

namespace App\Access\Commands\DisableUser;

use App\Access\AccessCommand;
use App\Access\Policies\UserAccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner disables the user account of this address so it is admitted nowhere, and every inbox of the user ends for it.
 *
 * @extends AccessCommand<null>
 */
#[HandledBy(DisableUserHandler::class)]
#[Authorize(UserAccountPolicy::class, AccessType::Edit)]
final readonly class DisableUserCommand extends AccessCommand
{
    public function __construct(public string $email) {}
}
