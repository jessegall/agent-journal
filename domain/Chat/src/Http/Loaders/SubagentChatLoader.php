<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Inboxes\Dtos\InboxMembers;
use App\Inboxes\Models\Inbox;
use App\Projects\Exceptions\ModelMissing;
use App\Sessions\Contracts\AgentDirectory;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\ChatRowsPageData;
use Domain\Chat\Exceptions\SubagentViewRefused;
use Domain\Chat\Repositories\Support\ChatWindowReader;

/**
 * The newest page of the conversation in the inbox a subagent shares with its parent, its brief first, read when the
 * subagent is opened in the subagent view; an agent the viewer cannot see has none to read.
 */
final readonly class SubagentChatLoader
{
    public function __construct(private AgentDirectory $agents, private ChatWindowReader $pages) {}

    public function __invoke(AgentInput $input): ChatRowsPageData
    {
        $this->agents->visibleAgent($input->agentId);
        $child = Agent::findExisting($input->agentId);
        $inbox = $this->sharedInboxOf($child);

        return $this->pages->entriesBefore($inbox->id, null);
    }

    private function sharedInboxOf(Agent $child): Inbox
    {
        if (! $child->isSubagent()) {
            throw SubagentViewRefused::notSubagent($child->id);
        }

        $members = new InboxMembers([ActorReference::forAgent($child->parent_agent_id), ActorReference::of($child)]);

        return Inbox::findAddressedTo($members) ?? throw ModelMissing::for(Inbox::class, $child->id);
    }
}
