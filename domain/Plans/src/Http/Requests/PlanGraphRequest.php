<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Web\Concerns\ReadsRouteNumber;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A Suggest, Apply or Undo on the graph of the plan the route names; the graph's version it was read at comes along.
 */
#[Scoped]
final class PlanGraphRequest extends FormRequest
{
    use ReadsRouteNumber;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly PlanResolver $plan,

    ) {}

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
        $found = $this->plan->numbered($this->routeNumber('plan'))->optional()->resolve();
        $plan = $found->getOrThrow(new NotFoundHttpException());

        return $plan;
    }
}
