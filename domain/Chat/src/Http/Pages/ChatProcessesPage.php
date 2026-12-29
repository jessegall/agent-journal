<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Shell\Events\ProcessLineEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ProcessListData;
use App\Http\Layouts\Settings\ProcessesPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Requests\ChatProcessesRequest;
use Domain\Chat\Http\Resolvers\ChatProcessesDataResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the processes of its agent and its child agents in the panel beside it.
 */
#[TypeScript]
#[PageRequest(ChatProcessesRequest::class)]
#[PanelComponent('components/list/ProcessList', ProcessesPageLayout::class)]
#[EmptyNotice('chat.pages.processes.empty_notice.title', 'chat.pages.processes.empty_notice.text')]
#[ChildScreen('processes', 'chats.processes', 'chat.pages.processes.label', Icon::Terminal, 40, isTab: false)]
final class ChatProcessesPage extends ChatPanelPageLayout
{
    /**
     * What runs, waits and ended lately, read again as anything in the line changes, as that moves the places.
     */
    #[DataResolver(ChatProcessesDataResolver::class, reloadSignals: [ProcessLineEvent::class])]
    public LiveProp|ProcessListData $processes;
}
