<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class CancelSignInHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private SignInAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private AccountSignInService $signIns,

    ) {}

    public function handle(CancelSignInCommand $command): void
    {
        $this->signIns->withinAttempt($command->attemptId, fn () => $this->cancelLive($command->attemptId));
    }

    private function cancelLive(string $attemptId): void
    {
        $attempt = $this->attempt->one($attemptId)->resolve();

        if ($attempt->isLive()) {
            $this->signIns->cancel($attempt);
        }
    }
}
