<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Loaders;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Data\AgentTasksInput;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Http\Support\TaskListPage;
use Domain\Tasks\Http\View\TaskListView;

/**
 * The first page of the tasks an agent holds, read when a subagent's Tasks tab opens; an agent the viewer cannot see
 * has none to read.
 */
final readonly class AgentTasksLoader
{
    public function __construct(
        private TaskRepository $tasks,
        private TaskListPage $views,
        #[Resolver]
        private AgentResolver $agentResolver,
    ) {}

    public function __invoke(AgentTasksInput $input): TaskListView
    {
        $agent = $this->agentResolver->oneById($input->agentId)->resolve();
        $held = $this->tasks->assignedTo($agent->assigneeIdentity(), new TaskListSelection());

        return $this->views->of($held);
    }
}
