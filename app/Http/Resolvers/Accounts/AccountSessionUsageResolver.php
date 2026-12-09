<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Accounts;

use App\Accounts\Dtos\Support\AccountSessionSelection;
use App\Accounts\Dtos\Support\AccountSessionUsage;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\IdList;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The running and recent sessions of the accounts a list shows.
 *
 * @extends AbstractResolver<AccountSessionUsage>
 */
final class AccountSessionUsageResolver extends AbstractResolver
{
    /**
     * The most recent sessions a list shows of each account.
     */
    public const int RECENT_LIMIT = 5;

    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $running
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $recent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::RUNNING, AgentSessionResolver::OF_ACCOUNTS, 'ids')]
        private readonly AgentSessionResolver $running,

        #[Many, Scoped(AgentSessionResolver::RECENT_OF_EACH_ACCOUNT, 'limit', 'ids')]
        private readonly AgentSessionResolver $recent,

    ) {}

    /**
     * The resolver of the sessions of these accounts.
     *
     * @param  string|list<string>  ...$accountIds
     */
    public static function of(array|string ...$accountIds): self
    {
        $flatAccountIds = IdList::flatten($accountIds);

        $selection = new AccountSessionSelection($flatAccountIds, self::RECENT_LIMIT);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): AccountSessionUsage
    {
        $running = $this->running->resolve();
        $recent = $this->recent->resolve();

        return new AccountSessionUsage($running, $recent);
    }
}
