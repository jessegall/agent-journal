<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Http\Layouts\StartedAgentTabPageLayout;
use Domain\Chat\Http\Requests\StartedAgentChatRequest;
use Domain\Chat\Http\Resolvers\StartedAgentConversationResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The chat tab of a child agent beside its chat.
 */
#[PageRequest(StartedAgentChatRequest::class)]
#[ChildScreen('chat', 'chats.subagents.chat', 'chat.frontend.reader.started_agent_reader.chat', Icon::Speech, 20)]
#[ChildAddress('chat/{at?}', 'chats.subagents.chat')]
final class StartedAgentChatPage extends StartedAgentTabPageLayout
{
    /**
     * The messages the agents wrote each other.
     *
     * @var list<TalkMessageData>
     */
    #[Computed]
    #[DataCollectionOf(TalkMessageData::class)]
    public LiveProp|array $childMessages {
        get => DataResolver::liveReadWithLateEvents($this->messages->resolve(...), $this->messages->reloadEvents(...));
    }

    #[Hidden, FromContainer(StartedAgentConversationResolver::class)]
    public StartedAgentConversationResolver $messages;
}
