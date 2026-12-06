<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

#[Scoped(SignInAttempt::class, [new IdScope(new EntryValue('command.attemptId'))])]
final readonly class WatchSignInHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $signInAttempt
     */
    public function __construct(
        private AccountSignInService $signIns,
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private SignInAttemptResolver $signInAttempt,
    ) {}

    public function handle(WatchSignInCommand $command): bool
    {
        return $this->signIns->watch($this->signInAttempt->resolve(), $command->containerId);
    }
}
