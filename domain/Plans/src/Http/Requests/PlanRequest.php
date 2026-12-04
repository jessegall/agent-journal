<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Web\Concerns\ReadsRouteNumber;
use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Http\Requests\Concerns\ReadsOutlinePages;
use Domain\Plans\Http\Requests\Concerns\ReadsPlanFilters;
use Domain\Plans\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The plan a record page shows, named by its route; by the record's number; a number no record has is not found. Its
 * query may ask for a page of the plan's outline.
 */
final class PlanRequest extends FormRequest
{
    use ReadsOutlinePages;
    use ReadsPlanFilters;
    use ReadsRouteNumber;
    use ReadsRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            ...$this->outlinePageRules(),
            ...$this->planFilterRules(),
        ];
    }

    public function filters(): PlanFiltersData
    {
        return $this->planFilters();
    }

    /**
     * The tab the address opens the reader at, Tasks when it names none.
     */
    public function chosenTab(): string
    {
        if ($this->hasRouteValue('tab')) {
            return $this->routeText('tab');
        }

        return 'tasks';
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

    public function planId(): string
    {
        return Plan::resolveIdOfNumber($this->routeNumber('plan')) ?? throw new NotFoundHttpException();
    }
}
