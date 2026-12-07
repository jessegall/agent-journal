<?php

declare(strict_types=1);

namespace App\Accounts\Commands\EnsureScenarioAccount;

use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\Account;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverKey;
use App\Drivers\Scenario\ScenarioDriver;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(Account::class, new PredicateScope('ofDriverAcrossOwners', ScenarioDriver::KEY))]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::HostControl, 'scenario account')]

/**
 * Signs the scenario driver in once, so a replay has an account to start on.
 */
final readonly class EnsureScenarioAccountHandler implements CommandHandler
{
    /**
     * The word the scenario sign-in takes in place of a key.
     */
    private const string PASTED_WORD = 'scenario';

    /**
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private AccountResolver $accounts,

    ) {}

    /**
     * @return Generator<int, StartSignInCommand|SubmitSignInCodeCommand, mixed, void>
     */
    public function handle(EnsureScenarioAccountCommand $command): Generator
    {
        if ($this->accounts->exists()) {
            return;
        }

        $scenarioDriver = DriverKey::fromString(ScenarioDriver::KEY);

        $attempt = yield from Child::result(new StartSignInCommand($scenarioDriver, SignInMethod::ApiKey));
        yield new SubmitSignInCodeCommand($attempt->id, self::PASTED_WORD);
    }
}
