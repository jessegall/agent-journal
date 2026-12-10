<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SignInAgain;

use App\Accounts\Commands\OpenSignInAttempt\OpenSignInAttemptCommand;
use App\Accounts\Models\Account;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use Generator;

#[Atomic]
final readonly class SignInAgainHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * @return Generator<int, OpenSignInAttemptCommand, mixed, RecordIdentity>
     */
    public function handle(SignInAgainCommand $command): Generator
    {
        $account = $this->account->resolve();

        $this->drivers->signInProtocolOf($account->driver, $account->sign_in_method);

        $open = new OpenSignInAttemptCommand($account->driver, $account->sign_in_method, $account->id);

        return yield from $this->childResult($open);
    }
}
