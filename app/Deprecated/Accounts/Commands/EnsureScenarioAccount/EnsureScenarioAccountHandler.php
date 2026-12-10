<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\EnsureScenarioAccount;

use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\Scenario\ScenarioDriver;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Accounts\Commands\EnsureScenarioAccount\EnsureScenarioAccountCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Signs the scenario driver in once, so a replay has an account to start on.
 */
final readonly class EnsureScenarioAccountHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * The word the scenario sign-in takes in place of a key.
     */
    private const string PASTED_WORD = 'scenario';

    /**
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private AccountResolver $accounts,

    ) {}

    /**
     * @return Generator<int, StartSignInCommand|SubmitSignInCodeCommand, mixed, void>
     */
    public function handle(EnsureScenarioAccountCommand $command): Generator
    {
        if ($this->accounts->ofDriverAcrossOwners('scenario')->exists()) {
            return;
        }

        $scenarioDriver = DriverKey::fromString(ScenarioDriver::KEY);

        $attempt = yield from $this->childResult(new StartSignInCommand($scenarioDriver, SignInMethod::ApiKey));
        yield new SubmitSignInCodeCommand($attempt->id, self::PASTED_WORD);
    }
}
