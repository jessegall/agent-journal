<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

#[Handles(ShowAccountLoginChallengeCommand::class)]
final readonly class ShowAccountLoginChallengeHandler extends CommandHandler
{
    /**
     * Shows the login's challenge.
     */
    public function handle(AccountLogin $login, LoginChallengeData $challenge): AccountLogin
    {
        $login->showChallenge($challenge);

        return $login;
    }
}
