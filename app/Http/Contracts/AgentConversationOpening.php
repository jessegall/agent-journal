<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use App\Http\Pages\ListPage\Data\PageActionData;

/**
 * How the viewer opens their conversation with an agent: the action a domain offers for it, with its other ways as
 * options, or none while no domain offers conversations or the viewer has none with the agent.
 */
interface AgentConversationOpening
{
    /**
     * The action that opens a conversation with the agent, with its options; none when nothing offers one.
     */
    public function openingOf(string $agentId): PageActionData|null;
}
