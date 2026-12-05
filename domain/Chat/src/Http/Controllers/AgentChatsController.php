<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Pages\Agents\AgentChatsPage;

/**
 * Renders an agent's Chats tab.
 */
final readonly class AgentChatsController
{
    public function __invoke(): AgentChatsPage
    {
        return AgentChatsPage::from();
    }
}
