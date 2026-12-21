<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\JoinAsUser;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Models\User;
use SensitiveParameter;

/**
 * Lets an added user join with the password they chose; refused once they have joined.
 *
 * @extends Command<User>
 */
#[InternalCommand]
final readonly class JoinAsUserCommand extends Command
{
    public function __construct(
        public string $userId,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
