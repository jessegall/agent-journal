<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Plans\Exceptions\PlanUnderReview;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Tasks\Events\TaskDescribed;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Phase::class, new PredicateScope('holdingTask', new Bind('taskId')))]

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Refuses a new title or brief for a task whose plan is under review, inside the transaction that changed it, so the
 * change rolls back; a task in no phase is never refused.
 */
final readonly class RefuseTaskChangeUnderReview implements Listener
{
    /**
     * @param  PhaseResolver<Option<Phase>>  $holder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('plan')]
        private PhaseResolver $holder,

    ) {}

    /**
     * @throws PlanUnderReview
     */
    public function handle(TaskDescribed $event): void
    {
        $holder = $this->holder->resolve();
        $holder->forAll(static fn (Phase $phase) => $phase->plan->assertNotUnderReview());
    }
}
