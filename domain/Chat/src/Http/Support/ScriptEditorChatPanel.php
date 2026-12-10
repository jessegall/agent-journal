<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Http\Contracts\LiveValueMarker;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\LiveEventList;
use App\Deprecated\Http\Pages\ChildPages\Contracts\PagePanel;
use App\Deprecated\Http\Pages\ChildPages\Data\PagePanelData;
use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatDebugLinesDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatMembersDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatRunningCommandDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatUnreadCountDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ConversationHeaderDataResolver;
use Domain\Chat\Http\Pages\Scripts\Resolvers\ScriptEditorChatDataResolver;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Inertia\OptionalProp;

/**
 * The script editor's chat: its addresses and the roots of its own conversation, each with a name no other chat on the
 * page shares, and each read again alone when its own part of the chat changes.
 *
 * @deprecated
 */
final readonly class ScriptEditorChatPanel implements PagePanel
{
    public const string EDITOR = 'scriptEditorChat';

    public const string CONVERSATION = 'editorConversation';

    public const string MEMBERS = 'editorMembers';

    public const string UNREAD_COUNT = 'editorUnreadCount';

    public const string RUNNING_COMMAND = 'editorRunningCommand';

    public const string DEBUG_LINES = 'editorDebugLines';

    public function __construct(
        private ScriptEditorChatDataResolver $editor,
        private ConversationHeaderDataResolver $conversation,
        private ChatMembersDataResolver $members,
        private ChatUnreadCountDataResolver $unreadCount,
        private ChatRunningCommandDataResolver $runningCommand,
        private ChatDebugLinesDataResolver $debugLines,
        private ScriptEditorChat $binding,
        private ChatScrollRequest $request,
        private LiveValueMarker $live,
        private ChatScrollSource $scroll,
        private AgentChoiceSource $choices,
    ) {}

    public static function descriptor(): PagePanelData
    {
        return PagePanelData::from([
            'key' => 'script-editor-chat',
            'label' => 'Chat',
            'component' => 'chat.script-editor-chat',
        ]);
    }

    public function properties(): array
    {
        $inbox = $this->boundInbox();

        return [
            self::EDITOR => $this->onActivity($this->editor),
            self::CONVERSATION => $this->onActivity($this->conversation),
            self::MEMBERS => $this->onInbox($this->members, PageData::ChatMembers, $inbox),
            self::UNREAD_COUNT => $this->onInbox($this->unreadCount, PageData::ChatUnread, $inbox),
            self::RUNNING_COMMAND => $this->onInbox($this->runningCommand, PageData::ChatCommand, $inbox),
            self::DEBUG_LINES => new OptionalProp($this->debugLines->resolve(...)),
            'agentChoices' => $this->choices->choices(),
            'chatScrollScopes' => $this->scroll->scopes(...),
            ...$this->scroll->properties(),
        ];
    }

    /**
     * The inbox the editor's chat is bound to, found only by a visit that names the editor's record.
     */
    private function boundInbox(): string|null
    {
        $profile = $this->request->editorKey();

        if ($profile === null || $this->request->editorRecord() === null) {
            return null;
        }

        return $this->binding->currentBinding($profile)?->inboxId;
    }

    /**
     * The resolver's value as a prop read only when asked for, and again on the agents' activity.
     *
     * @param  PageDataResolver<mixed>  $resolver
     */
    private function onActivity(PageDataResolver $resolver): OptionalProp
    {
        return $this->live->markOn(new OptionalProp($resolver->resolve(...)), LiveEventList::AGENT_ACTIVITY);
    }

    /**
     * The resolver's value as a prop read only when asked for, and again on the event of the bound chat's inbox; as it
     * is while no inbox is bound.
     *
     * @param  PageDataResolver<mixed>  $resolver
     */
    private function onInbox(PageDataResolver $resolver, PageData $event, string|null $inbox): OptionalProp
    {
        $prop = new OptionalProp($resolver->resolve(...));

        if ($inbox === null) {
            return $prop;
        }

        return $this->live->markOn($prop, [$event->eventNameFor($inbox)]);
    }
}
