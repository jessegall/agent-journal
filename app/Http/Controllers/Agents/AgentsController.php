<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Agents\AgentGeneralPage;
use App\Http\Pages\Agents\AgentSessionsPage;
use App\Http\Pages\Agents\AgentsIndexPage;
use App\Http\Pages\Agents\AgentSubagentsPage;
use Inertia\Response;

/**
 * The Agents page, on its own address and with an agent read beside the list, rendered from its page object.
 *
 * @deprecated
 */
final readonly class AgentsController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(AgentsIndexPage::class);
    }

    public function general(): Response
    {
        return $this->renderPage(AgentGeneralPage::class);
    }

    public function sessions(): Response
    {
        return $this->renderPage(AgentSessionsPage::class);
    }

    public function subagents(): Response
    {
        return $this->renderPage(AgentSubagentsPage::class);
    }
}
