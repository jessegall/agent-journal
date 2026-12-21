<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;

/**
 * The terminal tab of a subagent beside its chat.
 */
#[ChildScreen('terminal', 'chats.subagents.terminal', 'chat.frontend.reader.subagent_reader.terminal', Icon::Terminal, 50)]
final class ChatSubagentTerminalPage extends ChatSubagentTabPageLayout {}
