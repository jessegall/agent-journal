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
 * Which plan to start, named by the route; by the record's number; a number no record has is not found.
 */
#[Scoped]
final class StartPlanRequest extends FormRequest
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
        return [];
    }

    public function planId(): string
    {
        return $this->plan->numbered($this->routeNumber('plan'))->resolveOrThrow(new NotFoundHttpException())->id;
    }
}
