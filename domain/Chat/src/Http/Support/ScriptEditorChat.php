<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Profiles\Script\Contracts\ScriptEditorConversationContribution;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\ScriptEditorBinding;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Data\ScriptEditorChatData;
use Domain\Chat\Support\AgentChatSummary;
use Domain\Chat\Support\ChatAgents;
use Illuminate\Contracts\Routing\UrlGenerator;
use Spatie\LaravelData\Optional;

final readonly class ScriptEditorChat implements ScriptEditorConversationContribution
{
    public function __construct(
        private CurrentActor $actors,
        private UrlGenerator $urls,
        private ChatAgents $agents,
        private ChatWindowReader $pages,
    ) {}

    public function panel(): string
    {
        return 'chat.script-editor-chat';
    }

    public function panelLabel(): string
    {
        return 'Chat';
    }

    public function conversation(ProfileKey $profile): ScriptEditorChatData
    {
        $owner = $this->actors->actor();
        $binding = ScriptEditorBinding::findCurrentFor($profile, $owner->id);
        $start = $this->urls->route('chat.script-editor.start', ['profile' => $profile->key], false);

        if ($binding === null || ! InboxMember::isAttached($binding->inbox_id, $owner)) {
            return new ScriptEditorChatData($start, null, null, false, Optional::create());
        }

        return $this->attachedConversation($profile, $binding, $start);
    }

    private function attachedConversation(
        ProfileKey $profile,
        ScriptEditorBinding $binding,
        string $start,
    ): ScriptEditorChatData {
        $resource = $binding->asResource();

        $position = [
            'profile' => $profile->key,
            'placement' => $resource->id,
        ];

        $agent = $this->agents->visibleAgent($resource->agentId);
        $inbox = Inbox::findById($resource->inboxId);
        $activity = new AgentChatSummary($inbox->id, 0, null, false);
        $option = AgentOptionData::fromAgentOption($agent, $activity, '', false, false, []);
        $conversation = $this->pages->pageFor($agent, $inbox, null);

        $chat = ChatData::build()->agents([$option])
            ->selectedAgentId($agent->agentId)
            ->selectedInboxId($inbox->id)
            ->conversation($conversation)
            ->finish();

        $replace = $this->urls->route('chat.script-editor.replace', $position, false);
        $remove = $this->urls->route('chat.script-editor.remove', $position, false);

        return new ScriptEditorChatData(
            $start,
            $replace,
            $remove,
            $resource->stoppedAt !== null,
            $chat,
            $resource->id,
        );
    }
}
