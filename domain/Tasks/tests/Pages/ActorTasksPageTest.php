<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\ActorTasksPage;
use Domain\Tasks\Resources\TaskResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ActorTasksPage::class)]
final class ActorTasksPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsAssignments;

    public function test_the_page_lists_only_the_tasks_of_the_actor_its_route_names(): void
    {
        $owner = $this->actor();
        $assignedTask = $this->taskOf($owner);

        $this->taskOf($this->actor());

        $this->get("/tasks/actors/{$owner->actorId()}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('breadcrumbs.0.href', route('tasks.index'))
            ->has('results.items', 1)
            ->where('results.items.0.key', $assignedTask->id));
    }

    public function test_the_page_of_an_agent_lists_the_tasks_its_children_hold_too(): void
    {
        $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $parentTask = $this->taskOf($parent);
        $childTask = $this->taskOf($child);

        $this->get("/tasks/actors/{$parent->actorId()}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 2)
            ->where('results.items.0.key', $childTask->id)
            ->where('results.items.1.key', $parentTask->id));
    }

    public function test_the_filters_count_only_the_tasks_of_the_agent_and_its_children(): void
    {
        $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $this->taskOf($parent);
        $this->taskOf($child);
        $this->taskOf($this->actor());

        $page = $this->get("/tasks/actors/{$parent->actorId()}")->inertiaProps();

        $this->assertSame(2, max(array_column($page['filters']['choices'], 'count')));
    }

    public function test_the_page_asks_no_more_for_many_children_than_for_one(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Host');
        $parent = $this->agentOn($accountId);
        $uri = "/tasks/actors/{$parent->actorId()}";

        $this->childrenOf($parent, $accountId, 1);

        $this->app->forgetScopedInstances();
        $ofOne = $this->queriesOn('agents', fn (): mixed => $this->get($uri)->assertOk());

        $this->childrenOf($parent, $accountId, 4);

        // A request begins without what the one before it kept.
        $this->app->forgetScopedInstances();
        $ofFive = $this->queriesOn('agents', fn (): mixed => $this->get($uri)->assertOk());

        $this->assertSameSize($ofOne, $ofFive);
    }

    public function test_the_tasks_of_an_agent_lead_back_to_the_agent(): void
    {
        $this->actor();

        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));

        $this->get(route('tasks.actor', $agent->actorId()))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('breadcrumbs.0.href', route('agents.index'))
            ->where('breadcrumbs.1.label', 'Ada')
            ->where('breadcrumbs.1.href', route('agents.show', $agent->id)));
    }

    /**
     * Gives the agent as many child agents its driver started.
     */
    #[WritesRecords('native agents, which only a driver starts')]
    private function childrenOf(AgentResource $parent, string $accountId, int $count): void
    {
        foreach (range(1, $count) as $_) {
            Agent::query()->findOrFail($this->agentOn($accountId)->id)->forceFill([
                'parent_id' => $parent->id,
                'start_type' => AgentStartType::Native,
            ])->saveQuietly();
        }
    }

    /**
     * @return TaskResource
     */
    private function taskOf(Actor $actor): TaskResource
    {
        return $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
            ),
        );
    }
}
