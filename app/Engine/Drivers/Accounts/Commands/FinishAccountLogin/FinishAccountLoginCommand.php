<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\FinishAccountLogin;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

/**
 * Ends a login whose program exited: it connects the account its folder now holds, or fails with the reason.
 */
final readonly class FinishAccountLoginCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(AccountLogin::class)]
        public string $loginId,
        public bool $isLoginHeld,
        public string $failure,
    ) {}
}
