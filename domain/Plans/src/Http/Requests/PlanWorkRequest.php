<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\DataFormRequest;
use App\Http\Requests\Web\Concerns\ParsesRouteNumber;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Dtos\PlanWorkAssignment;
use Domain\Plans\Http\Resolvers\NumberedPlanResolver;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Assigning or reassigning a plan's work from its page: the plan by its route number, the chosen recipient, and for a
 * reassignment the holder and reference the dispatcher saw, so a newer holder is not overwritten.
 *
 * @extends DataFormRequest<PlanWorkAssignment>
 *
 * @deprecated
 */
#[Scoped]
final class PlanWorkRequest extends DataFormRequest
{
    use ParsesRouteNumber;

    public function workRoot(): RecordIdentity
    {
        $number = $this->routeNumber('plan');
        $plan = NumberedPlanResolver::withNumber($number)->resolve()->getOrThrow(new NotFoundHttpException());

        return new RecordIdentity(Plan::linkType(), $plan->id);
    }

    protected function dataClass(): string
    {
        return PlanWorkAssignment::class;
    }
}
