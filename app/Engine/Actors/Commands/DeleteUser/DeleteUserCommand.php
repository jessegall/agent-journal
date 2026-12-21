<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\DeleteUser;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Deletes a user, who can no longer sign in; what they wrote stays, under their name. Only an owner may, and never
 * themselves.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class DeleteUserCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $userId) {}
}
