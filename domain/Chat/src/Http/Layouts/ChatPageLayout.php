<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Enums\Icon;
use App\Http\Pages\PageObject;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Http\Requests\ChatRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object every chat page extends: the tabs of the viewer's chats, the conversation of one and the panels that
 * open beside it.
 */
abstract class ChatPageLayout extends PageObject
{
    /**
     * The name of the new chat dialog.
     */
    public const string NEW_CHAT_DIALOG = 'chats.create';

    #[Hidden, FromContainer(ChatStore::class)]
    public ChatStore $chats;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    /**
     * What the page shows around the conversation: its tabs, the composer's texts and the panels.
     */
    #[Computed]
    public ClosureLazy|ChatLayoutData $layout {
        get => Lazy::closure($this->layoutOf(...));
    }

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'chat/Chat';
    }

    /**
     * The panels that open beside the conversation, each naming the page's prop it shows.
     *
     * @return list<ChatPanelData>
     */
    protected function panels(): array
    {
        return [
            new ChatPanelData('activity', 'Activity', Icon::Activity, 'No tools used yet.'),
            new ChatPanelData('subagents', 'Subagents', Icon::Agents, 'No subagents started yet.'),
        ];
    }

    /**
     * The form of a new chat: its name and the agent it is with.
     */
    final public static function newChatForm(ChatStore $chats): CreationFormData
    {
        $agentOptions = $chats->agentOptions();
        $fields = [
            CreationFieldData::text('label', 'Name', 'What the chat is about'),
            CreationFieldData::choice('agent', 'Agent', 'Choose an agent', $agentOptions),
        ];
        $url = route('chats.store');

        return CreationFormData::of(self::NEW_CHAT_DIALOG, 'New chat', $fields, 'Start chat', $url);
    }

    /**
     * Builds what the page shows around the conversation.
     */
    private function layoutOf(): ChatLayoutData
    {
        $inbox = $this->chatRequest->record();
        $tabs = $this->chats->tabsOf($this->current->actor());
        $listHref = route('chats.index');

        return ChatLayoutData::from([
            'title' => $inbox->label,
            'tabs' => $tabs,
            'currentKey' => $inbox->id,
            'tabsLabel' => 'Open chats',
            'listLabel' => 'All chats',
            'listHref' => $listHref,
            'emptyText' => 'No messages yet. Write the first one below.',
            'composerPlaceholder' => 'Write a message',
            'sendLabel' => 'Send',
            'panels' => $this->panels(),
            'closePanelLabel' => 'Close the panel',
            'widthLabel' => 'Width of the chat',
            'newChatLabel' => 'New chat',
            'newChatForm' => self::newChatForm($this->chats),
        ]);
    }
}
