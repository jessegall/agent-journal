<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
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

        #[Paged, Scoped(RuleResolver::LISTED_BY, 'list', new PageScope('page'))]
        private readonly RuleResolver $rules,

    ) {}

    /**
     * The resolver of this page of the list.
     */
    public static function of(RuleListQuery $list, RecordPage $page): self
    {
        $selection = new RuleListPageSelection($list, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return LengthAwarePaginator<int, Rule>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        return $this->rules->resolve();
    }
}
