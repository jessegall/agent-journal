<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Web\Concerns\ParsesRouteNumber;
use Domain\Plans\Http\Resolvers\NumberedPlanResolver;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A Suggest, Apply or Undo on the graph of the plan the route names; the graph's version it was read at comes along.
 *
 * @deprecated
 */
#[Scoped]
final class PlanGraphRequest extends FormRequest
{
    use ParsesRouteNumber;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'planId' => [
                'nullable',
                'string',
                'max:26',
            ],
            'version' => [
                'nullable',
                'string',
                'max:64',
            ],
            'baseVersion' => [
                'nullable',
                'string',
                'max:64',
            ],
        ];
    }

    public function plan(): Plan
    {
        $found = NumberedPlanResolver::withNumber($this->routeNumber('plan'))->resolve();
        $plan = $found->getOrThrow(new NotFoundHttpException());

        return $plan;
    }
}
