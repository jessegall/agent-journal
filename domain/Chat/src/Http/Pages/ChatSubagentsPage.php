<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Data\ChatSubagentsData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatSubagentsDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Subagents panel beside it.
 */
#[TypeScript]
#[PanelComponent('components/panel/ChatSubagentsPanel')]
#[ChildScreen('subagents', 'chats.subagents', 'chat.pages.subagents.label', Icon::Agents, 40)]
#[EmptyNotice('chat.pages.subagents.empty_notice.title', 'chat.pages.subagents.empty_notice.text')]
final class ChatSubagentsPage extends ChatPanelPageLayout
{
    /**
     * One page of the subagents started in the chat, the newest first.
     */
    #[Computed]
    public LiveProp|ChatSubagentsData $items {
        get => DataResolver::liveReadOf($this->subagentItems->resolve(...), $this->agents->subagentProgressSignals());
    }

    #[Hidden, FromContainer(ChatSubagentsDataResolver::class)]
    public ChatSubagentsDataResolver $subagentItems;
}
