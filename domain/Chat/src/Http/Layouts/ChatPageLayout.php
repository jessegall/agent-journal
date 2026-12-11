<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Enums\Icon;
use App\Http\Pages\PageObject;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Inboxes\Enums\Reaction;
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
            new ChatPanelData(
                'activity',
                'Activity',
                Icon::Activity,
                'No tools used yet',
                'Each tool the agent uses shows here as it works, with what it was given and what it gave back.',
            ),
            new ChatPanelData(
                'subagents',
                'Subagents',
                Icon::Agents,
                'No subagents started yet',
                'A subagent the agent starts for a side job shows here with its brief and its answer.',
            ),
            new ChatPanelData(
                'terminal',
                'Terminal',
                Icon::Terminal,
                'No commands run yet',
                'Each command the agent runs in its shell shows here with what it printed.',
            ),
            new ChatPanelData(
                'edits',
                'File edits',
                Icon::File,
                'No files changed yet',
                'Each file the agent changes shows here with the lines it added and removed.',
            ),
        ];
    }

    /**
     * Builds what the page shows around the conversation.
     */
    private function layoutOf(): ChatLayoutData
    {
        $inbox = $this->chatRequest->record();
        $tabs = $this->chats->tabsOf($this->current->actor());
        $listHref = route('chats.index');
        $firstUnreadKey = $this->chats->firstUnreadOf($inbox->id, $this->current->actor());

        return ChatLayoutData::from([
            'title' => $inbox->label,
            'tabs' => $tabs,
            'currentKey' => $inbox->id,
            'tabsLabel' => 'Open chats',
            'listLabel' => 'All chats',
            'listHref' => $listHref,
            'firstUnreadKey' => $firstUnreadKey,
            'emptyText' => 'No messages yet. Write the first one below.',
            'composerPlaceholder' => 'Write a message',
            'sendLabel' => 'Send',
            'panels' => $this->panels(),
            'closePanelLabel' => 'Close the panel',
            'inspectorLabel' => 'Inspector',
            'inputLabel' => 'Input',
            'outputLabel' => 'Output',
            'noOutputText' => 'No output yet.',
            'markWhenLabel' => 'When',
            'reactions' => array_column(Reaction::cases(), 'value'),
            'widthLabel' => 'Width of the chat',
            'newChatLabel' => 'New chat',
            'newChatHref' => route('chats.new'),
        ]);
    }
}
