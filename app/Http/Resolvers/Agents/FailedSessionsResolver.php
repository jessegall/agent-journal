<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Records\Dtos\Support\RecordPageSelection;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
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

        #[Paged, Load('agent'), Scoped(AgentSessionResolver::FAILED_RECENT_FIRST, new PageScope('page'))]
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
        $page = $this->sessions->resolve();

        return collect($page->items());
    }
}
