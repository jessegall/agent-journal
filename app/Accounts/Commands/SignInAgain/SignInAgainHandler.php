<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SignInAgain;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(Account::class, [
    new IdScope(new EntryValue('command.accountId')),
])]

// ----------[ Class ]----------

final readonly class SignInAgainHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private AccountSignInService $signIns,

    ) {}

    public function handle(SignInAgainCommand $command): string
    {
        $account = $this->account->resolve();

        return $this->signIns->start($account->driver, $account->sign_in_method, $account)->id;
    }
}
