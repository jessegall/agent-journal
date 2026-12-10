<?php

declare(strict_types=1);

namespace App\Access\Commands\EnableUser;

use App\Access\AccessCommand;
use App\Access\Policies\UserAccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;

/**
 * The owner enables the user account of this address again, so it may sign in.
 *
 * @extends AccessCommand<null>
 */
#[Authorize(UserAccountPolicy::class, AccessType::Update)]
final readonly class EnableUserCommand extends AccessCommand
{
    public function __construct(public string $email) {}
}
