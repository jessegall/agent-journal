<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Resolver\Attributes\Resolver;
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

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ScriptEditorBindingResolver $binding,

        #[Resolver]
        private InboxMemberResolver $member,

        #[Resolver]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private UrlGenerator $urls,
        private ChatAgentReader $agents,
        private ChatWindowReader $pages,

    ) {}

    public function currentBinding(ProfileKey $profile): ScriptEditorBinding|null
    {
        $owner = $this->actors->actor();
        $found = $this->binding->currentFor($profile, $owner->id)->optional()->resolve();

        if ($found->isEmpty()) {
            return null;
        }

        $binding = $found->get();

        if (! $this->member->isAttached($binding->inbox_id, $owner)->resolve()) {
            return null;
        }

        return $binding;
    }

    public function forProfile(ProfileKey $profile): ScriptEditorChatData
    {
        $binding = $this->currentBinding($profile);
        $start = $this->urls->route('chat.script-editor.start', ['profile' => $profile->key], false);

        if ($binding === null) {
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
        $inbox = $this->inbox->one($resource->inboxId)->resolve();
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
            $resource->stoppedAt !== null,
            $chat,
            $resource->id,
        );
    }
}
