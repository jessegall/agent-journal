<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\SubagentMessageEntryData;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;
use Domain\Chat\Http\Requests\ChatSubagentChatRequest;
use Domain\Chat\Http\Resolvers\ChatSubagentConversationResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The chat tab of a subagent beside its chat.
 */
#[PageRequest(ChatSubagentChatRequest::class)]
#[ChildScreen('chat', 'chats.subagents.chat', 'chat.frontend.reader.subagent_reader.chat', Icon::Speech, 20)]
final class ChatSubagentChatPage extends ChatSubagentTabPageLayout
{
    /**
     * The cards of the messages the agents wrote each other.
     *
     * @var list<SubagentMessageEntryData>
     */
    #[Computed]
    #[DataCollectionOf(SubagentMessageEntryData::class)]
    public LiveProp|array $subagentMessages {
        get => DataResolver::liveReadOfNamedEvents($this->messages->resolve(...), $this->messages->reloadEvents(...));
    }

    #[Hidden, FromContainer(ChatSubagentConversationResolver::class)]
    public ChatSubagentConversationResolver $messages;
}
