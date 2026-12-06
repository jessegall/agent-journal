<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class WatchSignInHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('attemptId'), Locked]
        private SignInAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private AccountSignInService $signIns,

    ) {}

    public function handle(WatchSignInCommand $command): bool
    {
        return $this->signIns->watch($this->attempt->resolve(), $command->containerId);
    }
}
