<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Rules\Dtos\Support\RuleListPageSelection;
use Domain\Rules\Dtos\Support\RuleListQuery;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of a list of rules, with the list's total.
 *
 * @extends AbstractResolver<LengthAwarePaginator<int, Rule>>
 */
final class RuleListPageResolver extends AbstractResolver
{
    /**
     * @param  RuleResolver<LengthAwarePaginator<int, Rule>>  $rules
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged]
        private readonly RuleResolver $rules,

        // ----------[ Dependencies ]----------

        private readonly RuleListPageSelection $page,

    ) {}

    /**
     * The resolver of this page of the list.
     */
    public static function of(RuleListQuery $list, RecordPage $page): self
    {
        $selection = new RuleListPageSelection($list, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return LengthAwarePaginator<int, Rule>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        return $this->rules->listedBy($this->page->list)->resolve();
    }
}
