<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\DataFormRequest;
use App\Http\Requests\Web\Concerns\ReadsRouteNumber;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Dtos\PlanWorkAssignment;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Assigning or reassigning a plan's work from its page: the plan by its route number, the chosen recipient, and for a
 * reassignment the holder and reference the dispatcher saw, so a newer holder is not overwritten.
 *
 * @extends DataFormRequest<PlanWorkAssignment>
 */
#[Scoped]
final class PlanWorkRequest extends DataFormRequest
{
    use ReadsRouteNumber;

    public function __construct(#[Resolver]
        private readonly PlanResolver $planResolver) {}

    public function workRoot(): RecordIdentity
    {
        $planId = $this->planResolver->numbered($this->routeNumber('plan'))->optional()->resolve()->getOrThrow(new NotFoundHttpException())->id;

        return new RecordIdentity(Plan::linkType(), $planId);
    }

    protected function dataClass(): string
    {
        return PlanWorkAssignment::class;
    }
}
