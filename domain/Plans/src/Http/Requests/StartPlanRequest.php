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
 * Which plan to start, named by the route; by the record's number; a number no record has is not found.
 *
 * @deprecated
 */
#[Scoped]
final class StartPlanRequest extends FormRequest
{
    use ParsesRouteNumber;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function planId(): string
    {
        return NumberedPlanResolver::withNumber($this->routeNumber('plan'))->resolve()->getOrThrow(new NotFoundHttpException())->id;
    }
}
