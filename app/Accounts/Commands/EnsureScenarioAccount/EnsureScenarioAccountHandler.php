<?php

declare(strict_types=1);

namespace App\Accounts\Commands\EnsureScenarioAccount;

use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Accounts\Enums\SignInMethod;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverKey;
use App\Drivers\Scenario\ScenarioDriver;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('the replay account is signed in whole or not at all')]
final readonly class EnsureScenarioAccountHandler implements CommandHandler
{
    /**
     * The word the scenario sign-in takes in place of a key.
     */
    private const string PASTED_WORD = 'scenario';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AccountResolver $account,

    ) {}

    /**
     * @return Generator<int, StartSignInCommand|SubmitSignInCodeCommand, mixed, void>
     */
    public function handle(EnsureScenarioAccountCommand $command): Generator
    {
        $scenarioDriver = DriverKey::fromString(ScenarioDriver::KEY);

        if ($this->account->hasAnyFor($scenarioDriver)->resolve()) {
            return;
        }

        $attemptId = (yield from Child::run(new StartSignInCommand($scenarioDriver, SignInMethod::ApiKey)))->get();

        yield new SubmitSignInCodeCommand($attemptId, self::PASTED_WORD);
    }
}
