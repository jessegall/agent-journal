<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\CreateFirstUser;

use App\Engine\Bus\Command;
use SensitiveParameter;

/**
 * Creates the journal's first user.
 */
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
