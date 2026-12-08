<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Agents\Enums\AccessType;
use App\Http\Pages\PageDataResolver;
use App\Support\NumberedPage;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Data\TaskDependencyActionsData;
use Domain\Tasks\Data\TaskDependencyChoiceData;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Spatie\LaravelData\Optional;

/**
 * What the caller may do with the waits of the task on its Waits tab: the task's own policy decides Edit (add,
 * remove) and Admin (skip); an ended task offers none, with the reason; a search lists at most ten other tasks.
 *
 * @extends PageDataResolver<TaskDependencyActionsData>
 */
#[Scoped]
final class TaskDependencyActionsDataResolver extends PageDataResolver
{
    private const int CHOICES = 10;

    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskRepository $tasks,
        private readonly Gate $gate,
    ) {}

    protected function resolveValue(): TaskDependencyActionsData
    {
        return $this->waitActionsOf($this->request, $this->request->targetId());
    }

    /**
     * What the caller may do with the task's waits: the task's own policy decides Edit (add, remove) and Admin
     * (skip); an ended task offers none, with the reason; a search lists at most ten other tasks.
     */
    private function waitActionsOf(TaskRequest $input, string $taskId): TaskDependencyActionsData
    {
        $task = TaskResolver::one($taskId)->resolve();

        $canEdit = $this->gate->allows(AccessType::Edit->ability(), $task);
        $canSkip = $this->gate->allows(AccessType::Admin->ability(), $task);

        $hasEnded = $task->status->hasEnded();
        $search = $input->prerequisiteSearch();

        $choices = $this->choices($search, $hasEnded);

        $others = array_filter($choices, fn (TaskCard $card) => $card->id !== $taskId);
        $choiceData = array_map(fn (TaskCard $card) => TaskDependencyChoiceData::ofCard($card), $others);

        return TaskDependencyActionsData::from([
            'canEdit' => ! $hasEnded && $canEdit,
            'canSkip' => ! $hasEnded && $canSkip,
            'choices' => array_values($choiceData),
            'reason' => $hasEnded
                ? "Task {$task->number} has ended, so its waits no longer change."
                : Optional::create(),
        ]);
    }

    /**
     * @return list<TaskCard>
     */
    private function choices(string $search, bool $hasEnded): array
    {
        if ($this->hasNoDependencySearch($search, $hasEnded)) {
            return [];
        }

        return $this->tasks->list(
            new TaskListSelection(search: $search, page: new NumberedPage(1, self::CHOICES)),
        )->cards;
    }

    /**
     * @phpstan-assert-if-false !='' $search
     */
    private function hasNoDependencySearch(string $search, bool $hasEnded): bool
    {
        return $search === '' || $hasEnded;
    }
}
