<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Assignees;

use App\Agents\Models\Agent;
use App\Deprecated\Records\Dtos\Support\IdPageSelection;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The agents not retired on one page after a cursor, oldest first, with one more to show whether a page follows.
 *
 * @extends AbstractResolver<Collection<int, Agent>>
 */
final class UnretiredAgentPageResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly AgentResolver $agents,

        // ----------[ Dependencies ]----------

        private readonly IdPageSelection $page,

    ) {}

    /**
     * The resolver of the page after the page's cursor.
     */
    public static function of(IdListPage $page): self
    {
        $selection = new IdPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Agent>
     */
    protected function resolveValue(): Collection
    {
        return $this->agents->unretiredOnIdPage($this->page->page)->resolve();
    }
}
