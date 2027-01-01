<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Events\GoalDecided;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\ReturnUnbegunTask;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\NextTaskReader;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Notifies an agent of the task it was given with nothing to do, and offers what it left to cheaper agents.
 */
final readonly class FollowGoalDecision
{
    public function __construct(
        private Settings $settings,
        private NextTaskReader $tasks,
        private AgentsApi $agents,
        private Dispatcher $jobs,
    ) {}

    /**
     * Notifies the agent, looks again after a while whether it began, and asks each cheaper agent in turn.
     */
    public function handle(GoalDecided $event): void
    {
        foreach ($event->granted->flatMap(self::taskOf(...)) as $task) {
            $this->jobs->dispatch(new NotifyTaskChange($task->id, $event->actorId, $event->actorId, TaskNews::Next));
            $this->jobs->dispatch(new ReturnUnbegunTask($task->id, $event->actorId, $task->holder_revision));
        }

        if ($this->settings->isOn(TasksRootState::AGENTS_CHOOSE)) {
            return;
        }

        // Each of them reaches less than this agent, so the hand-outs that follow one another come to an end.
        foreach ($this->tasks->cheaperFor($event->actorId) as $cheaperId) {
            $this->agents->handOutGoals([$cheaperId]);
        }
    }

    /**
     * The task the offer named, as it is now; none for a goal of another kind.
     *
     * @param  GoalOffer  $offer
     * @return Option<Task>
     */
    private static function taskOf(GoalOffer $offer): Option
    {
        if (! $offer->record->isOf(Task::class)) {
            return new None();
        }

        return Task::findById($offer->record->id);
    }
}
