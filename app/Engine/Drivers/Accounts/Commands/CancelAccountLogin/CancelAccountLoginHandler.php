<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CancelAccountLogin;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

#[Handles(CancelAccountLoginCommand::class)]
final readonly class CancelAccountLoginHandler extends CommandHandler
{
    /**
     * Ends the running sign-in.
     */
    public function handle(AccountLogin $login): AccountLogin
    {
        $login->cancel();

        return $login;
    }
}
