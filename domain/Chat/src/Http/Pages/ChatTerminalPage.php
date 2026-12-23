<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Requests\ChatTerminalRequest;
use Domain\Chat\Http\Resolvers\ChatTerminalDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Terminal panel beside it.
 */
#[TypeScript]
#[PanelComponent('components/display/ChatTerminalPanel')]
#[EmptyNotice('chat.pages.terminal.empty_notice.title', 'chat.pages.terminal.empty_notice.text')]
#[ChildScreen('terminal', 'chats.terminal', 'chat.pages.terminal.label', Icon::Terminal, 20, isTab: false)]
#[PageRequest(ChatTerminalRequest::class)]
final class ChatTerminalPage extends ChatPanelPageLayout
{
    /**
     * The commands the chat's agents ran and the files they read, the newest last.
     *
     * @var list<ChatTerminalLineData>
     */
    #[DataCollectionOf(ChatTerminalLineData::class)]
    #[Computed]
    public LiveProp|array $items {
        get => DataResolver::liveReadOfNamedEvents($this->lines->resolve(...), $this->lines->reloadEvents(...));
    }

    #[Hidden, FromContainer(ChatTerminalDataResolver::class)]
    public ChatTerminalDataResolver $lines;
}
