<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\EndSignIn;

use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Accounts\Commands\EndSignIn\EndSignInCommand;

/**
 * Ends the attempt with its status and reason.
 *
 * @deprecated
 */
final readonly class EndSignInHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SignInAttemptResolver $attempt,

    ) {}

    public function handle(EndSignInCommand $command): void
    {
        $attempt = $this->attempt->byId($command->attemptId)->resolve();

        $attempt->end($command->status, $command->reason);
    }
}
