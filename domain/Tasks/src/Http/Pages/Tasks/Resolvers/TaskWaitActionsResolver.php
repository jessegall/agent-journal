<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Http\Pages\Resolver;
use App\Support\NumberedPage;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Data\TaskWaitActionsData;
use Domain\Tasks\Data\TaskWaitChoiceData;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskFilters;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Policies\TaskPolicy;
use Spatie\LaravelData\Optional;

/**
 * What the caller may do with the waits of the task on its Waits tab: the task's own policy decides Edit (add,
 * remove) and Admin (skip); an ended task offers none, with the reason; a search lists at most ten other tasks.
 *
 * @extends Resolver<TaskWaitActionsData>
 */
final class TaskWaitActionsResolver extends Resolver
{
    private const int CHOICES = 10;

    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskRepository $tasks,
        private readonly CurrentAuthorizer $authorizer,
    ) {}

    public function resolve(): TaskWaitActionsData
    {
        return $this->waitActionsOf($this->request, $this->request->targetId());
    }

    /**
     * What the caller may do with the task's waits: the task's own policy decides Edit (add, remove) and Admin
     * (skip); an ended task offers none, with the reason; a search lists at most ten other tasks.
     */
    private function waitActionsOf(TaskRequest $input, string $taskId): TaskWaitActionsData
    {
        $task = Task::findForId($taskId);

        $allowed = $this->authorizer->filterActions(TaskPolicy::class, $task, [AccessType::Edit, AccessType::Admin]);

        $hasEnded = $task->status->hasEnded();
        $search = $input->prerequisiteSearch();

        $choices = $this->choices($search, $hasEnded);

        $others = array_filter($choices, fn (TaskCard $card) => $card->id !== $taskId);
        $choiceData = array_map(fn (TaskCard $card) => TaskWaitChoiceData::ofCard($card), $others);

        return TaskWaitActionsData::from([
            'canEdit' => ! $hasEnded && in_array(AccessType::Edit, $allowed, true),
            'canSkip' => ! $hasEnded && in_array(AccessType::Admin, $allowed, true),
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
        if ($search === '' || $hasEnded) {
            return [];
        }

        return $this->tasks->list(
            new TaskFilters(search: $search, page: new NumberedPage(1, self::CHOICES)),
        )->cards;
    }
}
