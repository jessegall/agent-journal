<?php

declare(strict_types=1);

namespace App\Accounts\Commands\PublishSignIn;

use App\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]

/**
 * Takes the account the attempt signs in, making a new one when it is for none, publishes the staged login on it and
 * completes the attempt.
 */
final readonly class PublishSignInHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SignInAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * @return Generator<int, CreateAccountCommand, mixed, void>
     */
    public function handle(PublishSignInCommand $command): Generator
    {
        $attempt = $this->attempt->resolve();

        $accountId = $attempt->account_id;

        if ($accountId === null) {
            $label = $attempt->method->accountNameFor($this->drivers->containerDriver($attempt->driver)->label());

            $created = yield from $this->childResult(new CreateAccountCommand($attempt->driver, label: $label, method: $attempt->method));

            $accountId = $created->id;
        }

        $account = AccountResolver::one($accountId)->locked()->resolve();

        $account->publishLogin($attempt->method, $attempt->id);
        $attempt->complete($account->id);
    }
}
