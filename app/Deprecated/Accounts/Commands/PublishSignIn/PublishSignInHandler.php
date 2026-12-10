<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\PublishSignIn;

use App\Deprecated\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Accounts\Commands\PublishSignIn\PublishSignInCommand;

/**
 * @deprecated
 */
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

        #[Lock]
        private SignInAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * @return Generator<int, CreateAccountCommand, mixed, void>
     */
    public function handle(PublishSignInCommand $command): Generator
    {
        $attempt = $this->attempt->byId($command->attemptId)->resolve();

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
