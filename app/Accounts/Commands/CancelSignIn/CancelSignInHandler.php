<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\SignInAttempt;

final readonly class CancelSignInHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(CancelSignInCommand $command): void
    {
        $attempt = SignInAttempt::findById($command->attemptId);

        if ($attempt->isLive()) {
            $this->signIns->cancel($attempt);
        }
    }
}
