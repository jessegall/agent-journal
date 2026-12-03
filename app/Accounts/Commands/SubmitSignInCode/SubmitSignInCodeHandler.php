<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;

final readonly class SubmitSignInCodeHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(SubmitSignInCodeCommand $command): void
    {
        $this->signIns->withinAttempt($command->attemptId, function () use ($command): void {
            $attempt = SignInAttempt::findLocked($command->attemptId);
            $this->signIns->submit($attempt, $command->code);
        });
    }
}
