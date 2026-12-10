<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Controllers;

use App\Http\Controllers\JournalController;
use Domain\Tasks\Http\Pages\Agents\AgentTasksPage;
use Inertia\Response;

/**
 * Renders an agent's Tasks tab.
 *
 * @deprecated
 */
final readonly class AgentTasksController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AgentTasksPage::class);
    }
}
