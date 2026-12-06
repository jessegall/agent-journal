<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RenameAccountHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private AccountResolver $accountResolver) {}

    public function handle(RenameAccountCommand $command): void
    {
        $account = $this->accountResolver->oneById($command->accountId)->resolve();
        $account->rename($command->label);
    }
}
