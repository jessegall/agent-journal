<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Http\Layouts\StartedAgentTabPageLayout;
use Domain\Chat\Http\Requests\StartedAgentTerminalRequest;
use Domain\Chat\Http\Resolvers\StartedAgentCommandsResolver;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The terminal tab of a child agent beside its chat.
 */
#[ChildScreen(
    'terminal',
    'chats.subagents.terminal',
    'chat.frontend.reader.started_agent_reader.terminal',
    Icon::Terminal,
    50,
)]
#[PageRequest(StartedAgentTerminalRequest::class)]
final class StartedAgentTerminalPage extends StartedAgentTabPageLayout
{
    #[Hidden, FromContainer(StartedAgentCommandsResolver::class)]
    public StartedAgentCommandsResolver $commands;

    /**
     * The commands the child agent ran, the newest last.
     *
     * @var LiveProp|list<ChatTerminalLineData>
     */
    #[Computed, DataCollectionOf(ChatTerminalLineData::class)]
    #[TypeScriptType('list<'.ChatTerminalLineData::class.'>')]
    public LiveProp|array $childCommands {
        get => $this->liveOfChild($this->commands->resolve(...));
    }

    /**
     * What the lines the viewer opened printed.
     *
     * @var OptionalProp|list<TerminalOutputData>
     */
    #[Computed, DataCollectionOf(TerminalOutputData::class)]
    public OptionalProp|array $terminalOutputs {
        get => Inertia::optional($this->commands->outputs(...));
    }
}
