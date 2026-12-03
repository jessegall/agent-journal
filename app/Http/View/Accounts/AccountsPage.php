<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\Data\AccountListPageData;
use App\Accounts\Resolvers\AccountPageResolver;
use App\Accounts\Resolvers\AccountsBackResolver;
use App\Accounts\Resolvers\ChosenAccountReaderResolver;
use App\Accounts\Resolvers\ChosenAccountResolver;
use App\Http\Pages\Attributes\Resolver;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Accounts page: a page of the owner's accounts, with the sign-in form while one is being added, and the account
 * chosen read beside them.
 */
#[TypeScript]
final class AccountsPage extends Data
{
    public function __construct(
        #[Resolver(ChosenAccountResolver::class)]
        public readonly string|null $chosen,
        #[Resolver(AccountsBackResolver::class)]
        public readonly string|null $back,
        #[Resolver(AccountPageResolver::class)]
        public readonly AccountListPageData $accounts,
        #[Resolver(ChosenAccountReaderResolver::class)]
        public readonly AccountReader|Optional $reader,
    ) {}
}
