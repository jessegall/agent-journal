<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RemoveAccount;

use App\Accounts\AccountLoginService;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RemoveAccountHandler implements CommandHandler
{
    public function __construct(
        private AccountLoginService $logins,
        #[Resolver]
        private AccountResolver $accountResolver,
    ) {}

    public function handle(RemoveAccountCommand $command): void
    {
        $account = $this->accountResolver->oneById($command->accountId)->resolve();
        $this->logins->remove($account->id);
        $account->remove();
    }
}
