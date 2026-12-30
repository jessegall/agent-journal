<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\ShowAccountLoginWait;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\LoginWaitData;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

#[Handles(ShowAccountLoginWaitCommand::class)]
final readonly class ShowAccountLoginWaitHandler extends CommandHandler
{
    /**
     * Shows what the login waits for.
     */
    public function handle(AccountLogin $login, LoginWaitData $wait): AccountLogin
    {
        $login->showWait($wait);

        return $login;
    }
}
