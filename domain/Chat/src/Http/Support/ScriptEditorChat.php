<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Support\EditorInbox;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Data\ScriptEditorChatData;
use Domain\Chat\Support\AgentChatSummary;
use Domain\Chat\Support\ChatAgentCatalogue;
use Illuminate\Contracts\Routing\UrlGenerator;
use Spatie\LaravelData\Optional;

final readonly class ScriptEditorChat
{
    public function __construct(

        private EditorInboxReader $editors,
        private CurrentActor $actors,
        private UrlGenerator $urls,
        private ChatAgentCatalogue $agents,
        private ConversationPager $pages,

    ) {}

    public function currentBinding(string $profile): EditorInbox|null
    {
        $owner = $this->actors->actor();
        $binding = $this->editors->currentForSubject($profile, $owner);

        if (! $this->isHeldBy($binding, $owner)) {
            return null;
        }

        return $binding;
    }

    public function forProfile(string $profile): ScriptEditorChatData
    {
        $binding = $this->currentBinding($profile);
        $start = $this->urls->route('chat.script-editor.start', ['profile' => $profile], false);

        if ($binding === null) {
            return ScriptEditorChatData::from([
                'startAddress' => $start,
                'replaceAddress' => null,
                'removeAddress' => null,
                'isStopped' => false,
                'chat' => Optional::create(),
            ]);
        }

        return $this->attachedConversation($profile, $binding, $start);
    }

    private function attachedConversation(
        string $profile,
        EditorInbox $binding,
        string $start,
    ): ScriptEditorChatData {
        $position = [
            'profile' => $profile,
            'placement' => $binding->bindingId,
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

        return ScriptEditorChatData::from([
            'startAddress' => $start,
            'replaceAddress' => $replace,
            'removeAddress' => $remove,
            'isStopped' => $binding->isStopped,
            'chat' => $chat,
            'position' => $binding->bindingId,
        ]);
    }

    /**
     * Whether the binding is there and its owner is still an active member of its inbox.
     *
     * @phpstan-assert-if-true !null $binding
     */
    private function isHeldBy(EditorInbox|null $binding, ActorReference $owner): bool
    {
        return $binding !== null && InboxResolver::one($binding->inboxId)->resolve()->hasActiveMember($owner);
    }
}
