<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;

/**
 * Shows what a running login needs the user to do.
 *
 * @extends Command<AccountLoginResource>
 */
#[InternalCommand]
final readonly class ShowAccountLoginChallengeCommand extends Command
{
    public function __construct(
        #[Target(AccountLogin::class)]
        public string $loginId,
        public LoginChallengeData $challenge,
    ) {}
}
