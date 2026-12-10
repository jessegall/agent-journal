<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use Domain\Tasks\Contracts\TaskSource;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Http\View\TaskListView;

/**
 * The first page of the tasks an agent holds, read when a subagent's Tasks tab opens; an agent the viewer cannot see
 * has none to read.
 *
 * @deprecated
 */
final readonly class AgentTasksRead
{
    public function __construct(

        private TaskSource $tasks,
        private TaskListPage $views,

    ) {}

    public function of(string $agentId): TaskListView
    {
        $agent = AgentResolver::one($agentId)->resolve();
        $held = $this->tasks->assignedTo($agent->assigneeIdentity(), new TaskListSelection());

        return $this->views->of($held);
    }
}
