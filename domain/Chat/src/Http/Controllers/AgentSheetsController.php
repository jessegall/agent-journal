<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentActivitySheetPage;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentTerminalSheetPage;
use Inertia\Response;

/**
 * An agent's page with its Recent activity or its Terminal open in a sheet beside it.
 *
 * @deprecated
 */
final readonly class AgentSheetsController extends JournalController
{
    public function activity(): Response
    {
        return $this->renderPage(AgentActivitySheetPage::class);
    }

    public function terminal(): Response
    {
        return $this->renderPage(AgentTerminalSheetPage::class);
    }
}
