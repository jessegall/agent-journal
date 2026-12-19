<?php

declare(strict_types=1);

namespace Domain\Plans\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Plans\Dto\PlanCompletedPayload;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\ScriptsDomain;
use Override;

/**
 * A plan that was completed, for agents and users alike.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
final readonly class PlanCompletedTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'PlanCompleted';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function domain(): string
    {
        return PlansDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return PlanCompleted::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return ['Agent', 'User'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return PlanCompletedPayload::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  PlanCompleted  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return Plan::query()->whereKey($occurrence->planId)->option()->map(PlanCompletedPayload::fromPlan(...));
    }
}
