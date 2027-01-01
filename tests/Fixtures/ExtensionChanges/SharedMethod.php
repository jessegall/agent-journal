<?php

use Domain\Agents\Contracts\AgentsApi;
use Domain\Tasks\Contracts\TasksApi;

final class SharedMethod
{
    public function __construct(private TasksApi $tasks, private AgentsApi $agents) {}

    public function assign(TasksApi $other): void
    {
        $this->tasks->assign();
        $other->assign();
    }
}
