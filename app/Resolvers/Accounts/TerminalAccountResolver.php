<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts;

use App\Accounts\Dtos\Support\TerminalAccountSelection;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Models\Account;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The account a host machine signs a driver's terminal sessions in with; none before its first terminal session.
 *
 * @extends AbstractResolver<Option<Account>>
 */
final class TerminalAccountResolver extends AbstractResolver
{
    /**
     * @param  AccountResolver<Option<Account>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        #[Scoped(
            AccountResolver::OF_DRIVER,
            AccountResolver::SIGNED_IN_BY,
            SignInMethod::Terminal,
            AccountResolver::LABELLED,
        )]
        private readonly AccountResolver $account,

    ) {}

    /**
     * The resolver of the selection's terminal account.
     */
    public static function of(TerminalAccountSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Account>
     */
    protected function resolveValue(): Option
    {
        return $this->account->resolve();
    }
}
