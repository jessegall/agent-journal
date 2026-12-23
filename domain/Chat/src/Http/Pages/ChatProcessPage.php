<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Shell\Events\ProcessEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\Data\ChatProcessData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Requests\ChatTerminalShowRequest;
use Domain\Chat\Http\Resolvers\ChatProcessDataResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a process of its agents in the panel beside it, with all it printed.
 */
#[TypeScript]
#[SharedTab(ChatTerminalPage::class)]
#[PanelComponent('components/panel/ChatProcessPanel')]
#[ChildAddress('terminal/{record}', 'chats.terminal.show')]
#[PageRequest(ChatTerminalShowRequest::class)]
final class ChatProcessPage extends ChatPanelPageLayout
{
    /**
     * The process as it stands now, read again as it starts and ends.
     */
    #[DataResolver(ChatProcessDataResolver::class, reloadSignals: [ProcessEvent::class])]
    public LiveProp|ChatProcessData $process;
}
