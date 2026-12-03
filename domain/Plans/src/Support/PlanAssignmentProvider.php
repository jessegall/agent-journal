<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignable;
use App\Assignments\Contracts\AssignableProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;

/**
 * Plans as assignable records: every signed-in actor may see every plan, and a plan's work is over once it is done or
 * cancelled.
 */
#[Scoped]
final readonly class PlanAssignmentProvider implements AssignableProvider
{
    public function __construct(private CurrentActor $actors) {}

    public function requireAssignable(RecordIdentity $record): Assignable
    {
        $this->actors->actor();

        return Plan::query()->whereKey(
            $record->id,
        )->lock('for key share')->firstOr(RecordUnavailable::throwing()->for($record));
    }

    /**
     * @param  list<RecordIdentity>  $records
     * @return list<RecordIdentity>
     */
    public function visibleRecords(array $records): array
    {
        $this->actors->actor();

        $visiblePlanIds = Plan::query()->whereKey(
            array_map(fn (RecordIdentity $record) => $record->id, $records),
        )->pluck('id')->all();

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
}
