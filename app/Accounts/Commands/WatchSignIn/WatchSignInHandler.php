<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;

final readonly class WatchSignInHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(WatchSignInCommand $command): bool
    {
        return $this->signIns->watch(SignInAttempt::findLocked($command->attemptId), $command->containerId);
    }
}
