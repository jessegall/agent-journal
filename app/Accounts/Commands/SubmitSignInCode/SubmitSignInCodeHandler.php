<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\SignInAttempt;

final readonly class SubmitSignInCodeHandler implements CommandHandler
{
    public function __construct(private AccountSignInService $signIns) {}

    public function handle(SubmitSignInCodeCommand $command): void
    {
        $this->signIns->submit(SignInAttempt::findById($command->attemptId), $command->code);
    }
}
