<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Records\Dtos\Support\RecordNumberSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Models\Plan;
use PhpOption\Option;
use Domain\Plans\Resolvers\PlanResolver;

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

        #[Optional, Scoped(PlanResolver::NUMBERED_IN_JOURNAL)]
        private readonly PlanResolver $plan,

    ) {}

    /**
     * The resolver of the plan of this number.
     */
    public static function withNumber(int $number): self
    {
        $selection = new RecordNumberSelection($number);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Plan>
     */
    protected function resolveValue(): Option
    {
        return $this->plan->resolve();
    }
}
