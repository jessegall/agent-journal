<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Exceptions\SubagentViewRefused;
use Domain\Chat\Support\ChatAgentCatalogue;

/**
 * The newest page of the conversation in the inbox a subagent shares with its parent, its brief first, read when the
 * subagent is opened in the subagent view; an agent the viewer cannot see has none to read.
 *
 * @deprecated
 */
final readonly class SubagentChatRead
{
    public function __construct(private ChatAgentCatalogue $agents, private ConversationPager $pages) {}

    public function of(string $agentId): ChatItemsPageData
    {
        $this->agents->visibleAgent($agentId);
        $child = AgentResolver::one($agentId)->resolve();
        $inbox = $this->sharedInboxOf($child);

        return $this->pages->entriesBefore($inbox->id);
    }

    private function sharedInboxOf(Agent $child): Inbox
    {
        if (! $child->isSubagent()) {
            throw SubagentViewRefused::notSubagent($child->id);
        }

        $missing = ModelMissing::for(Inbox::class, $child->id);

        return $child->parentInbox()->getOrThrow($missing);
    }
}
