<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Accounts;

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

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

        #[Many]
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
        return array_values($this->accounts->byLabel()->resolve()->all());
    }
}
