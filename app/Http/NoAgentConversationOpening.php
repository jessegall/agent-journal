<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Contracts\AgentConversationOpening;
use App\Http\Pages\ListPage\Data\PageActionData;

/**
 * The opening while no domain offers conversations: there is none.
 */
final readonly class NoAgentConversationOpening implements AgentConversationOpening
{
    public function openingOf(string $agentId): PageActionData|null
    {
        return null;
    }
}
