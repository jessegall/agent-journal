<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignable;
use App\Assignments\Contracts\AssignableProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Plans\Models\Phase;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Tasks\Contracts\TaskAssignmentRepository;
use Illuminate\Container\Attributes\Scoped;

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

        #[Locked(ReadLock::KeyShare)]
        private PhaseResolver $assignablePhases,

        #[Resolver]
        private PhaseTaskResolver $task,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private TaskAssignmentRepository $tasks,

    ) {}

    public function requireAssignable(RecordIdentity $record): Assignable
    {
        $this->actors->actor();

        $unavailable = RecordUnavailable::for($record);

        return $this->assignablePhases->option($record->id)->resolve()->getOrThrow($unavailable);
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

        $completion = $this->tasks->completionOf($taskGroups);

        $finished = array_filter($phaseIds, fn (string $phaseId) => $completion[$phaseId]->isFinished());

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
     * @param  list<string>  $ids
     * @return array<string, list<string>>
     */
    private function taskGroups(array $ids): array
    {
        $taskGroups = array_fill_keys($ids, []);

        $phaseTasks = $this->task->forPhasesByPosition($ids)->many()->resolve();

        foreach ($phaseTasks as $phaseTask) {
            $taskGroups[$phaseTask->phase_id][] = $phaseTask->task_id;
        }

        return $taskGroups;
    }
}
