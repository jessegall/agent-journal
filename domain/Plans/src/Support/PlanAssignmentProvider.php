<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignable;
use App\Assignments\Contracts\AssignableProvider;
use App\Processes\Data\RecoveryCall;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Plans as assignable records: every signed-in actor may see every plan, and a plan's work is over once it is done or
 * cancelled.
 */
#[Scoped]
final readonly class PlanAssignmentProvider implements AssignableProvider
{
    /**
     * @param  PlanResolver<Plan>  $assignablePlans
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PlanResolver $planResolver,

        #[Lock(ReadLock::KeyShare)]
        private PlanResolver $assignablePlans,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    public function requireAssignable(RecordIdentity $record): Assignable
    {
        $this->actors->actor();

        $unavailable = RecordUnavailable::for($record);

        return $this->assignablePlans->option($record->id)->locked(ReadLock::KeyShare)->resolve()->getOrThrow($unavailable);
    }

    /**
     * @param  list<RecordIdentity>  $records
     * @return list<RecordIdentity>
     */
    public function visibleRecords(array $records): array
    {
        $this->actors->actor();

        $requestedIds = array_map(fn (RecordIdentity $record) => $record->id, $records);
        $visiblePlanIds = $this->planResolver->existingIdsAmong($requestedIds)->resolve();

        $visible = array_filter($records, fn (RecordIdentity $record) => in_array($record->id, $visiblePlanIds, true));

        return array_values($visible);
    }

    public function ownersOf(array $records): array
    {
        return Plan::projectOwnersAmong(array_map(fn (RecordIdentity $record) => $record->id, $records));
    }

    /**
     * @param  list<Assignable>  $records
     * @return list<RecordIdentity>
     */
    public function finishedRecords(array $records): array
    {
        $finished = array_filter(
            $records,
            fn (Assignable $record) => $record instanceof Plan && $record->status->hasEnded(),
        );

        $assignmentIdentities = array_map(fn (Plan $plan) => $plan->assignmentIdentity(), $finished);

        return array_values($assignmentIdentities);
    }

    public function finishedRecovery(RecordIdentity $record): Option
    {
        return Some::create(new RecoveryCall('plans_read', ['plan_id' => $record->id]));
    }
}
