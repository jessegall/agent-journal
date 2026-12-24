<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;
use Domain\Chat\Http\Requests\ChatSubagentTerminalRequest;
use Domain\Chat\Http\Resolvers\SubagentCommandsResolver;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The terminal tab of a subagent beside its chat.
 */
#[ChildScreen(
    'terminal',
    'chats.subagents.terminal',
    'chat.frontend.reader.subagent_reader.terminal',
    Icon::Terminal,
    50,
)]
#[PageRequest(ChatSubagentTerminalRequest::class)]
final class ChatSubagentTerminalPage extends ChatSubagentTabPageLayout
{
    #[Hidden, FromContainer(SubagentCommandsResolver::class)]
    public SubagentCommandsResolver $commands;

    /**
     * The commands the subagent ran, the newest last.
     *
     * @var LiveProp|list<ChatTerminalLineData>
     */
    #[Computed, DataCollectionOf(ChatTerminalLineData::class)]
    #[TypeScriptType('list<'.ChatTerminalLineData::class.'>')]
    public LiveProp|array $subagentCommands {
        get => $this->liveOfSubagent($this->commands->resolve(...));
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
