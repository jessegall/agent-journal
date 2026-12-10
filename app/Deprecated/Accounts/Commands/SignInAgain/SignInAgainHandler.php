<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\SignInAgain;

use App\Deprecated\Accounts\Commands\OpenSignInAttempt\OpenSignInAttemptCommand;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\Accounts\Commands\SignInAgain\SignInAgainCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class SignInAgainHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * @return Generator<int, OpenSignInAttemptCommand, mixed, RecordIdentity>
     */
    public function handle(SignInAgainCommand $command): Generator
    {
        $account = $this->account->byId($command->accountId)->resolve();

        $this->drivers->signInProtocolOf($account->driver, $account->sign_in_method);

        $open = new OpenSignInAttemptCommand($account->driver, $account->sign_in_method, $account->id);

        return yield from $this->childResult($open);
    }
}
