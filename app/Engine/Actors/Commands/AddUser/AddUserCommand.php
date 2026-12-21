<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\AddUser;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Models\User;

/**
 * Adds a user, who joins once they chose a password of their own; only an owner may.
 *
 * @extends Command<User>
 */
#[InternalCommand]
final readonly class AddUserCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
    ) {}
}
