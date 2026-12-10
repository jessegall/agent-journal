<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Web\Concerns\ParsesRouteNumber;
use App\Http\Requests\Web\TargetFormRequest;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Http\Requests\Concerns\ParsesPlanFilters;
use Domain\Plans\Http\Resolvers\NumberedPlanResolver;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A task opened inside its plan, both named by their numbers in the route, with the plan page's own query carried along
 * so Back to the plan restores its page and search.
 *
 * @deprecated
 */
#[Scoped]
final class PlanTaskRequest extends TargetFormRequest
{
    use ParsesPlanFilters;
    use ParsesRouteNumber;

    private const array RETURN_KEYS = [
        'phase',
        'phases_after',
        'tasks_after',
        'revision',
        'q',
        'page',
        'state',
    ];

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return $this->planFilterRules();
    }

    public function filters(): PlanFiltersData
    {
        return $this->planFilters();
    }

    public function planNumber(): int
    {
        return $this->routeNumber('plan');
    }

    public function taskNumber(): int
    {
        return $this->routeNumber('task');
    }

    public function planId(): string
    {
        return NumberedPlanResolver::withNumber($this->planNumber())->resolve()->getOrThrow(new NotFoundHttpException())->id;
    }

    /**
     * The plan page's own query that was carried here, kept for the way back.
     *
     * @return array<string, string>
     */
    public function returnQuery(): array
    {
        $values = array_map(strval(...), $this->only(self::RETURN_KEYS));

        return array_filter($values, fn (string $value) => $value !== '');
    }

    protected function targetParameter(): string
    {
        return 'task';
    }
}
