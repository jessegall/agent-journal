<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\SignInAttempt;

final readonly class WatchSignInHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(WatchSignInCommand $command): bool
    {
        return $this->signIns->watch(SignInAttempt::findById($command->attemptId));
    }
}
