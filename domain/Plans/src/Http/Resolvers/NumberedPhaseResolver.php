<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Plans\Dtos\Support\PlanPhaseSelection;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use PhpOption\Option;

/**
 * The phase of this number in the plan; none when the plan has no such phase.
 *
 * @extends AbstractResolver<Option<Phase>>
 */
final class NumberedPhaseResolver extends AbstractResolver
{
    /**
     * @param  PhaseResolver<Option<Phase>>  $phase
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly PhaseResolver $phase,

        // ----------[ Dependencies ]----------

        private readonly PlanPhaseSelection $page,

    ) {}

    /**
     * The resolver of the plan's phase of this number.
     */
    public static function inPlan(string $planId, int $number): self
    {
        $selection = new PlanPhaseSelection($planId, $number);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Phase>
     */
    protected function resolveValue(): Option
    {
        return $this->phase->ofPlan($this->page->planId)->numbered($this->page->number)->resolve();
    }
}
