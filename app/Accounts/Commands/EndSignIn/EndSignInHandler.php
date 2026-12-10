<?php

declare(strict_types=1);

namespace App\Accounts\Commands\EndSignIn;

use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Ends the attempt with its status and reason.
 */
final readonly class EndSignInHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SignInAttemptResolver $attempt,

    ) {}

    public function handle(EndSignInCommand $command): void
    {
        $attempt = $this->attempt->resolve();

        $attempt->end($command->status, $command->reason);
    }
}
