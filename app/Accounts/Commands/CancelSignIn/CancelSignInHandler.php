<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class CancelSignInHandler implements CommandHandler
{
    public function __construct(
        private AccountSignInService $signIns,
        #[Locked]
        private SignInAttemptResolver $signInAttemptResolver,
    ) {}

    public function handle(CancelSignInCommand $command): void
    {
        $this->signIns->withinAttempt($command->attemptId, fn () => $this->cancelLive($command->attemptId));
    }

    private function cancelLive(string $attemptId): void
    {
        $attempt = $this->signInAttemptResolver->oneById($attemptId)->resolve();

        if ($attempt->isLive()) {
            $this->signIns->cancel($attempt);
        }
    }
}
