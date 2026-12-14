<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

#[Handles(SubmitAccountLoginCodeCommand::class)]
final readonly class SubmitAccountLoginCodeHandler extends CommandHandler
{
    public function __construct(private LoginLauncher $launcher) {}

    /**
     * Hands the waiting login the pasted code.
     */
    public function handle(SubmitAccountLoginCodeCommand $command, AccountLogin $login): AccountLogin
    {
        $waiting = $login->acceptingCode();

        $this->launcher->submitCode($command->loginId, $command->code);

        return $waiting;
    }
}
