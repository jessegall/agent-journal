<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\ReturnUnbegunTask;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskReceivers;
use Illuminate\Support\Facades\Queue;

/**
 * Seeds agents that are online, with tasks for them or for anyone.
 */
trait SeedsOnlineAgents
{
    use SeedsAssignments;

    /**
     * The account every agent made from now on is on; empty gives each agent an account of its own.
     *
     * @var list<string>
     */
    private array $sharedAccountIds = [];

    /**
     * Puts the agents made from now on onto one account, for a test that makes many and is not about accounts.
     */
    private function shareOneAccount(): void
    {
        $this->sharedAccountIds = [$this->codexAccount('Shared')];
    }

    /**
     * Keeps the hand-outs a command queues and the turns it starts from running, so the test runs each one itself.
     */
    private function holdHandOuts(): void
    {
        Queue::fake([HandOutTasks::class, ReturnUnbegunTask::class, StartWithNotice::class]);
    }

    /**
     * An agent that is online, does nothing and shares a chat with the signed-in user, on a model that reaches normal
     * work when none is named.
     */
    private function onlineAgent(string $model = 'gpt-6.1-terra'): Actor
    {
        $agent = $this->agentOnModel($model);

        $this->dispatch(new RecordActorPresenceCommand($agent->actorId()));
        $this->openInbox('Work', [$this->app->make(CurrentActor::class)->actor(), $agent]);

        return $agent;
    }

    /**
     * A new Codex agent on the model, on an account of its own.
     */
    private function agentOnModel(string $model): Actor
    {
        $data = CreateAgentData::new(driver: AppServerDriver::class, model: $model, effort: 'low');

        $accountId = array_first($this->sharedAccountIds) ?? $this->codexAccount('Agent');

        return $this->dispatch(new CreateAgentCommand($accountId, $data));
    }

    /**
     * Switches whether the agent takes new tasks.
     */
    private function switchNewTasks(Actor $agent, bool $isTaking): void
    {
        $found = $this->app->make(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->first();
        $data = UpdateAgentData::new(takesNewTasks: $isTaking);

        $this->dispatch(new UpdateAgentCommand($found->id, $data));
    }

    /**
     * Brings the signed-in user online, as a page that is open does.
     */
    private function userComesOnline(): Actor
    {
        $user = $this->app->make(CurrentActor::class)->actor();

        $this->dispatch(new RecordActorPresenceCommand($user->actorId()));

        return $user;
    }

    /**
     * An open task of the signed-in user for the holder, outside every project.
     */
    private function taskFor(Actor $holder, string $title = 'Fix the socket'): TaskResource
    {
        $data = CreateTaskData::new(title: $title, holder: $holder->actorId(), project: ProjectRecords::NO_PROJECT);

        return $this->dispatch(new CreateTaskCommand($data));
    }

    /**
     * An open task nobody has, outside every project.
     */
    private function unassignedTask(string $title = 'Write the docs', int|null $complexity = null): TaskResource
    {
        $data = CreateTaskData::new(
            title: $title,
            holder: TaskReceivers::ANYONE,
            project: ProjectRecords::NO_PROJECT,
            complexity: $complexity,
        );

        return $this->dispatch(new CreateTaskCommand($data));
    }

    /**
     * The task as it is now.
     */
    private function taskNow(string $taskId): Task
    {
        return Task::query()->findOrFail($taskId);
    }
}
