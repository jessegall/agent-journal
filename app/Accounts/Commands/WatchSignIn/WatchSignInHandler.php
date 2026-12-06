<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

#[Scoped(SignInAttempt::class, [new IdScope(new EntryValue('command.attemptId'))])]
final readonly class WatchSignInHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<SignInAttempt> & RecordResolver<SignInAttempt>  $signInAttempt
     */
    public function __construct(
        private AccountSignInService $signIns,
        #[Locked]
        private SignInAttemptResolver&RecordResolver $signInAttempt,
    ) {}

    public function handle(WatchSignInCommand $command): bool
    {
        return $this->signIns->watch($this->signInAttempt->resolve(), $command->containerId);
    }
}
