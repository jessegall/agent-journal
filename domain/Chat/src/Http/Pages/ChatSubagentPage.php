<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Sessions\Events\DriverRunEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatSubagentDataResolver;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a subagent of it in the panel beside it, and what it does as it works.
 */
#[TypeScript]
#[SharedTab(ChatSubagentsPage::class)]
#[PanelComponent('components/panel/ChatSubagentPanel')]
#[ChildAddress('subagents/{record}', 'chats.subagents.show')]
final class ChatSubagentPage extends ChatPanelPageLayout
{
    /**
     * The subagent, read again with every tool it uses and every change of what it works on.
     */
    #[Computed]
    public LiveProp|ChatSubagentData $subagent {
        get => DataResolver::liveReadOf($this->subagents->resolve(...), [
            DriverRunEvent::class,
            MessageEvent::class,
            AgentEvent::class,
            AgentWaitEvent::class,
            ...$this->subagents->reloadSignals(),
        ]);
    }

    #[Hidden, FromContainer(ChatSubagentDataResolver::class)]
    public ChatSubagentDataResolver $subagents;
}
