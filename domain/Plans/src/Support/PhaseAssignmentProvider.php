<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignable;
use App\Assignments\Contracts\AssignableProvider;
use App\Processes\Data\RecoveryCall;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\IdList;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;

/**
 * Phases as assignable records: every signed-in actor may see every phase, and a phase's work is over once it holds
 * tasks and every one of them ended; an empty phase is not over.
 */
#[Scoped]
final readonly class PhaseAssignmentProvider implements AssignableProvider
{
    /**
     * @param  PhaseResolver<Phase>  $assignablePhases
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PhaseResolver $phaseResolver,

        #[Lock(ReadLock::KeyShare)]
        private PhaseResolver $assignablePhases,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    public function requireAssignable(RecordIdentity $record): Assignable
    {
        $this->actors->actor();

        $unavailable = RecordUnavailable::for($record);

        return $this->assignablePhases->option($record->id)->locked(ReadLock::KeyShare)->resolve()->getOrThrow($unavailable);
    }

    /**
     * @param  list<RecordIdentity>  $records
     * @return list<RecordIdentity>
     */
    public function visibleRecords(array $records): array
    {
        $this->actors->actor();

        $requestedIds = array_map(fn (RecordIdentity $record) => $record->id, $records);
        $visiblePhaseIds = $this->phaseResolver->existingIdsAmong($requestedIds)->resolve();

        $visible = array_filter($records, fn (RecordIdentity $record) => in_array($record->id, $visiblePhaseIds, true));

        return array_values($visible);
    }

    public function ownersOf(array $records): array
    {
        return Phase::projectOwnersAmong(array_map(fn (RecordIdentity $record) => $record->id, $records));
    }

    /**
     * The phases among the records whose tasks all ended, with every phase's tasks read in one query.
     *
     * @param  list<Assignable>  $records
     * @return list<RecordIdentity>
     */
    public function finishedRecords(array $records): array
    {
        $phaseIds = $this->phaseIds($records);

        $taskGroups = $this->taskGroups($phaseIds);

        $states = self::taskStatesOf($taskGroups);

        $finished = array_filter($phaseIds, fn (string $phaseId) => self::hasFinished($states, $taskGroups[$phaseId]));

        $identities = array_map(fn (string $phaseId) => new RecordIdentity(Phase::linkType(), $phaseId), $finished);

        return array_values($identities);
    }

    /**
     * @param  list<Assignable>  $records
     * @return list<string>
     */
    private function phaseIds(array $records): array
    {
        $phases = array_filter($records, fn (Assignable $record) => $record instanceof Phase);
        $ids = array_map(fn (Phase $phase) => $phase->id, $phases);

        return array_values($ids);
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return array<string, list<string>>
     */
    private function taskGroups(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $taskGroups = array_fill_keys($flatIds, []);

        foreach (EloquentCollection::make(PhaseResolver::collection($flatIds)->resolve()->all())->load('phaseTasks') as $phase) {
            $taskGroups[$phase->id] = $phase->taskIds();
        }

        return $taskGroups;
    }

    /**
     * The status of every task of the groups, by task id, read in one go.
     *
     * @param  array<string, list<string>>  $groups
     * @return array<string, TaskStatus>
     */
    private static function taskStatesOf(array $groups): array
    {
        $idGroups = array_values($groups);
        $ids = array_merge(...$idGroups);
        $taskIds = array_values(array_unique($ids));
        $tasks = TaskResolver::collection($taskIds)->resolve();

        return $tasks->pluck('status', 'id')->all();
    }

    /**
     * Whether a phase with these tasks is finished: it has a task, and every one of them ended.
     *
     * @param  string|list<string>  ...$taskIds
     * @param  array<string, TaskStatus>  $states
     */
    private static function hasFinished(array $states, array|string ...$taskIds): bool
    {
        $flatTaskIds = IdList::flatten($taskIds);

        $ended = array_filter($flatTaskIds, static fn (string $taskId) => $states[$taskId]->hasEnded());

        return $flatTaskIds !== [] && count($ended) === count($flatTaskIds);
    }

    public function finishedRecovery(RecordIdentity $record): Option
    {
        $phase = PhaseResolver::option($record->id)->resolve();

        return $phase->map(self::planRecovery(...));
    }

    private static function planRecovery(Phase $phase): RecoveryCall
    {
        $planId = $phase->asResource()->planId;

        return new RecoveryCall('plans_read', ['plan_id' => $planId]);
    }
}
