<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Deprecated\Records\Dtos\Support\RecordPageSelection;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Paged;
use App\Deprecated\Support\Resolver\RecordPage;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The sessions that stopped on an error, newest first, at most this many, with their agents.
 *
 * @extends AbstractResolver<Collection<int, AgentSession>>
 */
final class FailedSessionsResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<LengthAwarePaginator<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Load('agent')]
        private readonly AgentSessionResolver $sessions,

    ) {}

    /**
     * The resolver of the newest failed sessions, at most the limit.
     */
    public static function newest(int $limit): self
    {
        $page = new RecordPage(1, $limit);
        $selection = new RecordPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, AgentSession>
     */
    protected function resolveValue(): Collection
    {
        $page = $this->sessions->failedRecentFirst()->resolve();

        return collect($page->items());
    }
}
