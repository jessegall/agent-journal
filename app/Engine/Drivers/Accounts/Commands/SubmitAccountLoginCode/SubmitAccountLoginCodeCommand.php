<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

/**
 * Hands a waiting login the code the user pasted back.
 */
final readonly class SubmitAccountLoginCodeCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(AccountLogin::class)]
        public string $loginId,
        #[\SensitiveParameter]
        public string $code,
    ) {}
}
