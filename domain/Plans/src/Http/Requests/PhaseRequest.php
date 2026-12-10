<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Web\Concerns\ParsesRouteNumber;
use App\Http\Requests\Web\TargetFormRequest;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Http\Requests\Concerns\ParsesOutlinePages;
use Domain\Plans\Http\Requests\Concerns\ParsesPlanFilters;
use Domain\Plans\Http\Resolvers\NumberedPhaseResolver;
use Domain\Plans\Http\Resolvers\NumberedPlanResolver;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The phase a phase page shows, named by its plan's number and its own number within that plan; a plan or phase
 * number no record has is not found. It carries the plans list's filters, as the plans column stays beside it.
 *
 * @deprecated
 */
#[Scoped]
final class PhaseRequest extends TargetFormRequest
{
    use ParsesOutlinePages;
    use ParsesPlanFilters;
    use ParsesRouteNumber;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $outline = $this->outlinePageRules();
        $filters = $this->planFilterRules();

        return [
            ...$outline,
            ...$filters,
        ];
    }

    public function filters(): PlanFiltersData
    {
        return $this->planFilters();
    }

    /**
     * The number of the plan the address names, read without a query.
     */
    public function planNumber(): int
    {
        return $this->routeNumber('plan');
    }

    /**
     * The number of the phase the address names, read without a query.
     */
    public function phaseNumber(): int
    {
        return $this->routeNumber('phase');
    }

    public function phase(): Phase
    {
        $found = NumberedPlanResolver::withNumber($this->routeNumber('plan'))->resolve();
        $plan = $found->getOrThrow(new NotFoundHttpException());

        $number = $this->routeNumber('phase');
        $numbered = NumberedPhaseResolver::inPlan($plan->id, $number)->resolve();
        $phase = $numbered->getOrThrow(new NotFoundHttpException());

        return $phase->setRelation('plan', $plan);
    }

    protected function outlinePhase(): int
    {
        return $this->phaseNumber();
    }

    protected function targetParameter(): string
    {
        return 'phase';
    }
}
