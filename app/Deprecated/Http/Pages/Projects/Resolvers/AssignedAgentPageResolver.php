<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Agents\Models\Agent;
use App\Deprecated\Projects\Dtos\Support\ProjectPageSelection;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Paged;
use App\Deprecated\Support\Resolver\RecordPage;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of the agents the project page lists with the project, oldest first, never past the last page.
 *
 * @extends AbstractResolver<LengthAwarePaginator<int, Agent>>
 */
final class AssignedAgentPageResolver extends AbstractResolver
{
    /**
     * The most agents one page of a project's list shows.
     */
    public const int PAGE_SIZE = 100;

    /**
     * @param  AgentResolver<LengthAwarePaginator<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged]
        private readonly AgentResolver $agents,

        // ----------[ Dependencies ]----------

        private readonly ProjectPageSelection $page,

    ) {}

    /**
     * The resolver of this page of the project's assigned agents.
     */
    public static function of(string $projectId, int $number): self
    {
        $page = new RecordPage($number, self::PAGE_SIZE);
        $selection = new ProjectPageSelection($projectId, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return LengthAwarePaginator<int, Agent>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        return $this->agents->assignedListingIn($this->page->projectId)->resolve();
    }
}
