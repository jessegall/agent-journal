<?php

declare(strict_types=1);

namespace Domain\Plans\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\EventValues;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Plans\Dto\PlanCompletedPayload;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\ScriptsDomain;
use Override;

/**
 * A plan that was completed, for agents and users alike.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
#[SourceOf(PlanCompleted::class, hasWords: false)]
#[ScriptBinding('plans.completed', 'Agent', 'User')]
#[WordOf(PlansDomain::class, 'PlanCompleted', PlanCompletedPayload::class)]
final readonly class PlanCompletedTrigger implements EventValues, ScriptTrigger
{
    /**
     * {@inheritDoc}
     *
     * @param  PlanCompleted  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return Plan::findById($occurrence->planId)->map(PlanCompletedPayload::fromPlan(...));
    }
}
