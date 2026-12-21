<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;

/**
 * The files tab of a subagent beside its chat.
 */
#[ChildScreen('files', 'chats.subagents.files', 'chat.frontend.reader.subagent_reader.files', Icon::File, 40)]
final class ChatSubagentFilesPage extends ChatSubagentTabPageLayout {}
