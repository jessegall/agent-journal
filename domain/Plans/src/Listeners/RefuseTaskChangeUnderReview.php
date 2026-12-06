<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Events\TaskDescribed;

/**
 * Refuses a new title or brief for a task whose plan is under review, inside the transaction that changed it, so the
 * change rolls back; a task in no phase is never refused.
 */
#[InCommandTransaction]
final readonly class RefuseTaskChangeUnderReview implements Listener
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PlanResolver $plan,

        #[Resolver]
        private PhaseResolver $phase,

    ) {}

    /**
     * @throws PlanUnderReview
     */
    public function handle(TaskDescribed $event): void
    {
        $holder = $this->phase->holdingTask($event->taskId)->optional()->resolve();
        $holder->forAll(fn (Phase $phase) => $this->plan->editableWithId($phase->plan_id)->resolve());
    }
}
