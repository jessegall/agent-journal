<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use Domain\Tasks\Http\Pages\Agents\AgentTasksPage;

/**
 * Renders an agent's Tasks tab.
 */
final readonly class AgentTasksController
{
    public function __invoke(): AgentTasksPage
    {
        return AgentTasksPage::from();
    }
}
