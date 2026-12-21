<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;

/**
 * The activity tab of a subagent beside its chat.
 */
#[ChildScreen('activity', 'chats.subagents.activity', 'chat.frontend.reader.subagent_reader.activity', Icon::Activity, 30)]
final class ChatSubagentActivityPage extends ChatSubagentTabPageLayout {}
