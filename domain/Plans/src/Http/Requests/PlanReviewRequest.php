<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Requests;

use App\Http\Requests\Concerns\ReadsIdempotencyKey;
use App\Http\Requests\Web\Concerns\ReadsRouteNumber;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A review action on the plan page: the plan by its route number, the edition the decider read, the reason of a
 * request for changes, and the request key the Idempotency-Key header carries.
 */
#[Scoped]
final class PlanReviewRequest extends FormRequest
{
    use ReadsIdempotencyKey;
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
            ...$this->idempotencyKeyRules(),
            'edition' => [
                'sometimes',
                'integer',
                'min:1',
            ],
            'reason' => [
                'sometimes',
                'string',
                'max:'.Plan::NOTE_CHARACTER_LIMIT,
            ],
        ];
    }

    public function planId(): string
    {
        return $this->plan->numbered($this->routeNumber('plan'))->resolveOrThrow(new NotFoundHttpException())->id;
    }

    public function editionNumber(): int
    {
        return $this->integer('edition');
    }

    public function reason(): string
    {
        return trim($this->string('reason')->toString());
    }
}
