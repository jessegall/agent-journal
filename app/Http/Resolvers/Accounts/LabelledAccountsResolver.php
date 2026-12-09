<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Accounts;

use App\Accounts\Models\Account;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every account, by label.
 *
 * @extends AbstractResolver<list<Account>>
 */
final class LabelledAccountsResolver extends AbstractResolver
{
    /**
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AccountResolver::BY_LABEL)]
        private readonly AccountResolver $accounts,

    ) {}

    /**
     * The resolver of every account by label.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return list<Account>
     */
    protected function resolveValue(): array
    {
        return array_values($this->accounts->resolve()->all());
    }
}
