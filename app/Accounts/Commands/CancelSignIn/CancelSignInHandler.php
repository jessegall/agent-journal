<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;

final readonly class CancelSignInHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(CancelSignInCommand $command): void
    {
        $this->signIns->withinAttempt($command->attemptId, function () use ($command): void {
            $attempt = SignInAttempt::findLocked($command->attemptId);

            if ($attempt->isLive()) {
                $this->signIns->cancel($attempt);
            }
        });
    }
}
