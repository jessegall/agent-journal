<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SignInAgain;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SignInAgainHandler implements CommandHandler
{
    public function __construct(
        private AccountSignInService $signIns,
        #[Resolver]
        private AccountResolver $accountResolver,
    ) {}

    public function handle(SignInAgainCommand $command): string
    {
        $account = $this->accountResolver->oneById($command->accountId)->resolve();

        return $this->signIns->start($account->driver, $account->sign_in_method, $account)->id;
    }
}
