<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Delegation\Contracts\DispatchExtension;
use Domain\Delegation\Contracts\DispatchQuestions;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\DelegationDomain;
use Domain\Delegation\Dto\DispatchedRecord;
use Domain\Delegation\Dto\PlannedDispatch;
use Domain\Tasks\Commands\GiveTaskToAgent\GiveTaskToAgentCommand;
use Domain\Tasks\Dto\ModelAssignment;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Str;
use Override;

/**
 * Gives a task to the child agent that is started for it.
 */
#[RequiresOptionalDomain(DelegationDomain::class)]
final readonly class DispatchedTasks implements DispatchExtension, DispatchQuestions
{
    public function __construct(
        private RecordTypeRegistry $types,
        private TaskAccess $access,
        private TaskStartHolds $holds,
        private CommandBus $commands,
        private ModelQuestions $models,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordFor(DispatchAgentData $data, Actor $parent): Option
    {
        return $data->taskName()->map($this->recordOf(?, $parent));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handOver(DispatchAgentData $data, Actor $child): void
    {
        foreach ($data->taskName() as $name) {
            $taskId = $this->types->idOf(Task::class, $name);

            $this->commands->dispatch(new GiveTaskToAgentCommand($taskId, $child->actorId()));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(array $dispatches): Option
    {
        return $this->models->questionFor($this->aboveProfile($dispatches));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function remarkFor(array $dispatches): Option
    {
        return $this->models->remarkFor($this->assignmentsOf($dispatches));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepAnswer(array $dispatches, string $answer): void
    {
        $this->models->keepAnswer($this->aboveProfile($dispatches), $answer);
    }

    /**
     * The tasks of the dispatches that chose a model their profile does not name.
     *
     * @param  list<PlannedDispatch>  $dispatches
     * @return list<ModelAssignment>
     */
    private function aboveProfile(array $dispatches): array
    {
        $chosen = array_filter($dispatches, static fn (PlannedDispatch $one): bool => $one->isChosenModel);

        return $this->assignmentsOf(array_values($chosen));
    }

    /**
     * The task of each dispatch that names one, with the model its child agent would run.
     *
     * @param  list<PlannedDispatch>  $dispatches
     * @return list<ModelAssignment>
     */
    private function assignmentsOf(array $dispatches): array
    {
        $names = [];

        foreach ($dispatches as $place => $dispatch) {
            foreach ($dispatch->data->taskName() as $name) {
                $names[$place] = self::keyOf($name);
            }
        }

        if ($names === []) {
            return [];
        }

        // Looked up without a refusal: a name no task has is left to its own job, which stops no other.
        $found = Task::query()->namedByAny(array_values(array_unique($names)))->limit(count($names))->get();
        $tasks = $found->keyBy('id')->union($found->keyBy('number'));
        $assignments = [];

        foreach ($names as $place => $name) {
            foreach (Option::fromValue($tasks->get($name)) as $task) {
                $assignments[] = new ModelAssignment($task, $dispatches[$place]->model);
            }
        }

        return $assignments;
    }

    /**
     * The id or the number the name of a task stands for.
     */
    private static function keyOf(string $name): string
    {
        $named = Str::lower(Str::after($name, 'task:'));

        if (ctype_digit($named)) {
            return (string) (int) $named;
        }

        return $named;
    }

    /**
     * The task as the child agent gets it, whose holder changes once more with that; refused when the parent may not
     * give it to a child agent.
     */
    private function recordOf(string $name, Actor $parent): DispatchedRecord
    {
        $task = Task::query()->findOrFail($this->types->idOf(Task::class, $name));

        $this->access->assertMayGive($parent, $task);

        $this->access->assertWorksInProjectOf($parent, $task);

        $task->assertNotEnded();

        $this->holds->assertMayStart($task);

        $record = RecordReference::to(Task::class, $task->id);
        $text = __('tasks.prompts.dispatched', ['task' => $task->nameForAgents()]);

        return new DispatchedRecord($record, $text, $task->holder_revision + 1);
    }
}
