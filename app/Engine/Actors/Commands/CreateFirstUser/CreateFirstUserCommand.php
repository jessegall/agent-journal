<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\CreateFirstUser;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Command;
use App\Models\User;
use SensitiveParameter;

/**
 * Creates the journal's first user; of two requests at once, only one makes it.
 *
 * @extends Command<User>
 */
#[SerializedBy(User::class)]
final readonly class CreateFirstUserCommand extends Command
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
