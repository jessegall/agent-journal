<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Exceptions\SubagentViewRefused;
use Domain\Chat\Http\Support\ChatWindowReader;
use Domain\Chat\Support\ChatAgentReader;

/**
 * The newest page of the conversation in the inbox a subagent shares with its parent, its brief first, read when the
 * subagent is opened in the subagent view; an agent the viewer cannot see has none to read.
 */
final readonly class SubagentChatLoader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentResolver $agent,

        #[Resolver]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ChatAgentReader $agents,
        private ChatWindowReader $pages,

    ) {}

    public function __invoke(AgentInput $input): ChatItemsPageData
    {
        $this->agents->visibleAgent($input->agentId);
        $child = $this->agent->one($input->agentId)->resolve();
        $inbox = $this->sharedInboxOf($child);

        return $this->pages->entriesBefore($inbox->id, null);
    }

    private function sharedInboxOf(Agent $child): Inbox
    {
        if (! $child->isSubagent()) {
            throw SubagentViewRefused::notSubagent($child->id);
        }

        $missing = ModelMissing::for(Inbox::class, $child->id);

        return $this->inbox->sharedWithParentFor($child)->resolve()->getOrThrow($missing);
    }
}
