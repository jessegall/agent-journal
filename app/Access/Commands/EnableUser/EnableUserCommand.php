<?php

declare(strict_types=1);

namespace App\Access\Commands\EnableUser;

use App\Access\AccessCommand;
use App\Access\Policies\UserAccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner enables the user account of this address again, so it may sign in.
 *
 * @extends AccessCommand<null>
 */
#[HandledBy(EnableUserHandler::class)]
#[Authorize(UserAccountPolicy::class, AccessType::Edit)]
final readonly class EnableUserCommand extends AccessCommand
{
    public function __construct(public string $email) {}
}
