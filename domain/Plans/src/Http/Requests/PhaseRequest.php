<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Web\Concerns\ReadsRouteNumber;
use App\Http\Requests\Web\TargetFormRequest;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Http\Requests\Concerns\ReadsOutlinePages;
use Domain\Plans\Http\Requests\Concerns\ReadsPlanFilters;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The phase a phase page shows, named by its plan's number and its own number within that plan; a plan or phase
 * number no record has is not found. It carries the plans list's filters, as the plans column stays beside it.
 */
#[Scoped]
final class PhaseRequest extends TargetFormRequest
{
    use ReadsOutlinePages;
    use ReadsPlanFilters;
    use ReadsRouteNumber;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly PlanResolver $plan,

        #[Resolver]
        private readonly PhaseResolver $phase,

    ) {}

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

    public function phase(): Phase
    {
        $found = $this->plan->numbered($this->routeNumber('plan'))->optional()->resolve();
        $plan = $found->getOrThrow(new NotFoundHttpException());

        $number = $this->routeNumber('phase');
        $numbered = $this->phase->numberedInPlanId($plan->id, $number)->optional()->resolve();
        $phase = $numbered->getOrThrow(new NotFoundHttpException());

        return $phase->setRelation('plan', $plan);
    }

    protected function outlinePhase(): int
    {
        return $this->routeNumber('phase');
    }

    protected function targetParameter(): string
    {
        return 'phase';
    }
}
