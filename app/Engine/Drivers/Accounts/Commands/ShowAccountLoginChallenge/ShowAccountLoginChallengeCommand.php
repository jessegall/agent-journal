<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

/**
 * Shows what a running login asks the user to do.
 */
final readonly class ShowAccountLoginChallengeCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(AccountLogin::class)]
        public string $loginId,
        public LoginChallengeData $challenge,
    ) {}
}
