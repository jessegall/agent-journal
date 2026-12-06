<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

final readonly class RenameAccountHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<mixed> & RecordResolver<Account>  $account
     */
    public function __construct(
        #[Scoped([new IdScope(new EntryValue('command.accountId'))])]
        private AccountResolver&RecordResolver $account
    ) {}

    public function handle(RenameAccountCommand $command): void
    {
        $account = $this->account->resolve();
        $account->rename($command->label);
    }
}
