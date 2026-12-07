<?php

declare(strict_types=1);

namespace App\Accounts\Commands\StartSignIn;

use App\Accounts\Models\SignInAttempt;
use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;

final readonly class StartSignInHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(StartSignInCommand $command): SignInAttempt
    {
        return $this->signIns->start($command->driver, $command->method, null);
    }
}
