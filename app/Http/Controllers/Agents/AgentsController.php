<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Http\Pages\Agents\AgentGeneralPage;
use App\Http\Pages\Agents\AgentSessionsPage;
use App\Http\Pages\Agents\AgentsIndexPage;
use App\Http\Pages\Agents\AgentSubagentsPage;

/**
 * The Agents page, on its own address and with an agent read beside the list, rendered from its page object.
 */
final readonly class AgentsController
{
    public function index(): AgentsIndexPage
    {
        return AgentsIndexPage::from();
    }

    public function general(): AgentGeneralPage
    {
        return AgentGeneralPage::from();
    }

    public function sessions(): AgentSessionsPage
    {
        return AgentSessionsPage::from();
    }

    public function subagents(): AgentSubagentsPage
    {
        return AgentSubagentsPage::from();
    }
}
