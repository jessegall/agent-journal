<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Web\Concerns\ParsesRouteValue;
use App\Http\Requests\Web\TargetFormRequest;
use App\Http\RouteNumber;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Http\Requests\Concerns\ParsesOutlinePages;
use Domain\Plans\Http\Requests\Concerns\ParsesPlanFilters;
use Domain\Plans\Http\Resolvers\NumberedPlanResolver;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A page about one plan: its address names the plan's number, and the Graph tab may name a chosen task node.
 *
 * @deprecated
 */
#[Scoped]
final class PlanRequest extends TargetFormRequest
{
    use ParsesOutlinePages;
    use ParsesPlanFilters;
    use ParsesRouteValue;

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
     * The task node the address chooses in the graph; '' when it chooses none.
     */
    public function selectedNode(): string
    {
        if ($this->hasRouteValue('node')) {
            return $this->routeText('node');
        }

        return '';
    }

    protected function targetParameter(): string
    {
        return 'plan';
    }

    /**
     * A plan's address names its number; a number no plan has is not found.
     */
    protected function idOf(string $value): string
    {
        $number = RouteNumber::of($value);

        return NumberedPlanResolver::withNumber($number)->resolve()->getOrThrow(new NotFoundHttpException())->id;
    }
}
