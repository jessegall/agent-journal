<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\ChangeUserRole;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Models\User;

/**
 * Makes a user an owner, who manages the users, or no owner any more; only an owner may, and one always stays.
 *
 * @extends Command<User>
 */
#[InternalCommand]
final readonly class ChangeUserRoleCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $userId,
        public bool $isOwner,
    ) {}
}
