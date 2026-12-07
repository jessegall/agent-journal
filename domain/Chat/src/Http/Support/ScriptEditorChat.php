<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Contracts\EditorConversations;
use App\Agents\Dtos\EditorConversation;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Data\ScriptEditorChatData;
use Domain\Chat\Support\AgentChatSummary;
use Domain\Chat\Support\ChatAgentReader;
use Illuminate\Contracts\Routing\UrlGenerator;
use Spatie\LaravelData\Optional;

final readonly class ScriptEditorChat
{
    public function __construct(

        private EditorConversations $editors,
        private CurrentActor $actors,
        private UrlGenerator $urls,
        private ChatAgentReader $agents,
        private ChatWindowReader $pages,

    ) {}

    public function currentBinding(string $profile): EditorConversation|null
    {
        $owner = $this->actors->actor();
        $binding = $this->editors->currentForSubject($profile, $owner);

        if ($binding === null) {
            return null;
        }

        if (! InboxResolver::one($binding->inboxId)->resolve()->hasActiveMember($owner)) {
            return null;
        }

        return $binding;
    }

    public function forProfile(string $profile): ScriptEditorChatData
    {
        $binding = $this->currentBinding($profile);
        $start = $this->urls->route('chat.script-editor.start', ['profile' => $profile], false);

        if ($binding === null) {
            return new ScriptEditorChatData($start, null, null, false, Optional::create());
        }

        return $this->attachedConversation($profile, $binding, $start);
    }

    private function attachedConversation(
        string $profile,
        EditorConversation $binding,
        string $start,
    ): ScriptEditorChatData {
        $position = [
            'profile' => $profile,
            'placement' => $binding->placementId,
        ];

        $agent = $this->agents->visibleAgent($binding->agentId);
        $inbox = InboxResolver::one($binding->inboxId)->resolve();
        $activity = new AgentChatSummary($inbox->id, 0, null, false);
        $option = AgentOptionData::fromAgentOption($agent, $activity, '', false, false, []);
        $conversation = $this->pages->pageFor($agent, $inbox);

        $chat = ChatData::from([
            'selectedAgents' => [$option],
            'selectedAgentId' => $agent->agentId,
            'selectedInboxId' => $inbox->id,
            'conversation' => $conversation,
        ]);

        $replace = $this->urls->route('chat.script-editor.replace', $position, false);
        $remove = $this->urls->route('chat.script-editor.remove', $position, false);

        return new ScriptEditorChatData(
            $start,
            $replace,
            $remove,
            $binding->isStopped,
            $chat,
            $binding->placementId,
        );
    }
}
