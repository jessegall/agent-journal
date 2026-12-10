<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Dtos\Support\PlanListPageSelection;
use Domain\Plans\Dtos\Support\PlanListQuery;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of a list of plans, with the list's total.
 *
 * @extends AbstractResolver<LengthAwarePaginator<int, Plan>>
 */
final class PlanListPageResolver extends AbstractResolver
{
    /**
     * @param  PlanResolver<LengthAwarePaginator<int, Plan>>  $plans
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged]
        private readonly PlanResolver $plans,

        // ----------[ Dependencies ]----------

        private readonly PlanListPageSelection $page,

    ) {}

    /**
     * The resolver of this page of the list.
     */
    public static function of(PlanListQuery $list, RecordPage $page): self
    {
        $selection = new PlanListPageSelection($list, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return LengthAwarePaginator<int, Plan>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        return $this->plans->listedBy($this->page->list)->resolve();
    }
}
