<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Records\Dtos\Support\RecordNumberSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use PhpOption\Option;

/**
 * The plan of this number; none when no plan has it.
 *
 * @extends AbstractResolver<Option<Plan>>
 */
final class NumberedPlanResolver extends AbstractResolver
{
    /**
     * @param  PlanResolver<Option<Plan>>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly PlanResolver $plan,

        // ----------[ Dependencies ]----------

        private readonly RecordNumberSelection $page,

    ) {}

    /**
     * The resolver of the plan of this number.
     */
    public static function withNumber(int $number): self
    {
        $selection = new RecordNumberSelection($number);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Plan>
     */
    protected function resolveValue(): Option
    {
        return $this->plan->numberedInJournal($this->page->number)->resolve();
    }
}
