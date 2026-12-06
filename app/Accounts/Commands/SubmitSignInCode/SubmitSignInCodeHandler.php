<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class SubmitSignInCodeHandler implements CommandHandler
{
    public function __construct(
        private AccountSignInService $signIns,
        #[Locked]
        private SignInAttemptResolver $signInAttemptResolver,
    ) {}

    public function handle(SubmitSignInCodeCommand $command): void
    {
        $this->signIns->withinAttempt($command->attemptId, fn () => $this->submitTo($command->attemptId, $command->code));
    }

    private function submitTo(string $attemptId, string $code): void
    {
        $attempt = $this->signInAttemptResolver->oneById($attemptId)->resolve();
        $this->signIns->submit($attempt, $code);
    }
}
