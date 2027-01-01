<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Tasks\Contracts\ApprovedTaskCheck;
use Domain\Tasks\Contracts\TaskCheck;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Dto\PlannedWait;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\LaravelData\Optional;

/**
 * Checks what a task is asked to wait for and gives the waits to keep.
 */
final readonly class TaskWaitPlanner
{
    public function __construct(
        private TaskWaitSources $sources,
        private Journal $journal,
        private UserActorType $users,
    ) {}

    /**
     * The waits the values ask for; refuses one that is not there, is over already or would close a circle.
     *
     * @param  TaskResource  $task
     * @param  Actor  $actor
     * @param  BlockTaskData  $data
     * @return list<PlannedWait>
     */
    public function plan(TaskResource $task, Actor $actor, BlockTaskData $data): array
    {
        $planned = array_map($this->recordWait($task, $actor, ?), $data->waitsFor);

        if (! $data->until instanceof Optional) {
            $planned[] = self::timeWait($data->until);
        }

        if (! $data->check instanceof Optional) {
            $planned[] = $this->checkWait($task, $actor, $data->check);
        }

        if (count($planned) > BlockTaskData::WAITS_LIMIT) {
            throw TaskRefused::tooManyWaits(BlockTaskData::WAITS_LIMIT);
        }

        return $planned;
    }

    /**
     * The wait for the command: that of a user runs as it is, that of an agent once its user approved it.
     */
    private function checkWait(TaskResource $task, Actor $actor, string $command): PlannedWait
    {
        if ($this->users->includes($actor)) {
            $this->assertCanCheck($task, $actor);

            return new PlannedWait(TaskWaitTypes::CHECK, (string) Str::ulid(), new Some($command));
        }

        foreach ($this->journal->extensions()->implementing(ApprovedTaskCheck::class)->make() as $check) {
            return $check->request($actor, $task, $command);
        }

        throw TaskRefused::noCheckFolder();
    }

    /**
     * Refuses a check while nothing can run one.
     */
    private function assertCanCheck(TaskResource $task, Actor $actor): void
    {
        $checks = $this->journal->extensions()->implementing(TaskCheck::class)->make();

        if ($checks === []) {
            throw TaskRefused::noCheckFolder();
        }

        foreach ($checks as $check) {
            $check->assertCanRun($actor, $task->projectId);
        }
    }

    /**
     * The wait for the record a text such as task:01J... writes.
     */
    private function recordWait(TaskResource $task, Actor $actor, string $text): PlannedWait
    {
        $record = RecordReference::findInText($text)->getOrThrow(TaskRefused::unknownWait($text));
        $source = $this->sources->of($record->type)->getOrThrow(TaskRefused::unknownWait($text));
        $target = $source->find($actor, $record->id)->getOrThrow(TaskRefused::unknownWait($text));

        if ($target->isOver) {
            throw TaskRefused::alreadyOver($target->overLine);
        }

        if ($record->type === 'task') {
            $this->assertNoCircle($task, $record->id);
        }

        return new PlannedWait($record->type, $target->subjectId, inboxId: $target->inboxId);
    }

    /**
     * The wait for the time, which must still come.
     */
    private static function timeWait(string $until): PlannedWait
    {
        $at = CarbonImmutable::parse($until);

        if ($at->isPast()) {
            throw TaskRefused::alreadyOver(__('tasks.waits.time_came'));
        }

        $value = new Some($at->toIso8601String());

        return new PlannedWait(TaskWaitTypes::TIME, (string) Str::ulid(), $value, new Some($at));
    }

    /**
     * Refuses to wait for a task that waits, however far, for this one.
     */
    private function assertNoCircle(TaskResource $task, string $awaitedId): void
    {
        $seen = [];
        $ids = [$awaitedId];

        while ($ids !== []) {
            if (in_array($task->id, $ids, true)) {
                throw TaskRefused::circle($task->number);
            }

            $seen = [...$seen, ...$ids];

            $next = Task::query()->whereKey($ids)->with('waits')->get()
                ->flatMap(static fn (Task $waiting): Collection => $waiting->unmetWaits()->where('type', 'task'))
                ->pluck('subject_id')
                ->all();

            $ids = array_values(array_diff($next, $seen));
        }
    }
}
