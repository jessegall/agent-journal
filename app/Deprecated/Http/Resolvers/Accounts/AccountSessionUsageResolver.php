<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Accounts;

use App\Deprecated\Accounts\Dtos\Support\AccountSessionSelection;
use App\Deprecated\Accounts\Dtos\Support\AccountSessionUsage;
use App\Agents\Models\AgentSession;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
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

        #[Many]
        private readonly AgentSessionResolver $running,

        #[Many]
        private readonly AgentSessionResolver $recent,

        // ----------[ Dependencies ]----------

        private readonly AccountSessionSelection $page,

    ) {}

    /**
     * The resolver of the sessions of these accounts.
     *
     * @param  string|list<string>  ...$ids
     */
    public static function of(array|string ...$ids): self
    {
        $flatAccountIds = IdList::flatten($ids);

        $selection = new AccountSessionSelection($flatAccountIds, self::RECENT_LIMIT);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): AccountSessionUsage
    {
        $running = $this->running->running()->ofAccounts($this->page->ids)->resolve();
        $recent = $this->recent->recentOfEachAccount($this->page->limit, $this->page->ids)->resolve();

        return new AccountSessionUsage($running, $recent);
    }
}
