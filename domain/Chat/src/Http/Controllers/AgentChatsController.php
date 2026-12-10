<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Chat\Http\Pages\Agents\AgentChatsPage;
use Inertia\Response;

/**
 * Renders an agent's Chats tab.
 *
 * @deprecated
 */
final readonly class AgentChatsController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AgentChatsPage::class);
    }
}
