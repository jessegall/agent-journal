<?php

declare(strict_types=1);

namespace App\Accounts\Commands\OpenTerminalAccount;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * Answers the driver's terminal account labelled with the host, made when the host has none yet.
 */
final readonly class OpenTerminalAccountHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Option<Account>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        #[Scoped(AccountResolver::OF_DRIVER, AccountResolver::SIGNED_IN_BY, SignInMethod::Terminal, AccountResolver::LABELLED)]
        private AccountResolver $account,

    ) {}

    public function handle(OpenTerminalAccountCommand $command): Account
    {
        $existing = $this->account->resolve();

        if ($existing->isDefined()) {
            return $existing->get();
        }

        return Account::create($command->driver, $command->label, SignInMethod::Terminal);
    }
}
