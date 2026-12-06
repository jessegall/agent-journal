<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class WatchSignInHandler implements CommandHandler
{
    public function __construct(
        private AccountSignInService $signIns,
        #[Resolver]
        private SignInAttemptResolver $signInAttemptResolver,
    ) {}

    public function handle(WatchSignInCommand $command): bool
    {
        return $this->signIns->watch($this->signInAttemptResolver->lockedById($command->attemptId)->resolve(), $command->containerId);
    }
}
