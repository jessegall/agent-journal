<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\EndedNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the tasks linked to it listed in the panel beside it.
 */
#[TypeScript]
#[ListsRecords(Task::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildScreen('tasks', 'chats.tasks', 'tasks.chat_panel.label', Icon::Todos, 80)]
#[EmptyNotice('tasks.chat_panel.empty_notice.title', 'tasks.chat_panel.empty_notice.text')]
#[EndedNotice('tasks.chat_panel.ended_notice.title', 'tasks.chat_panel.ended_notice.text')]
final class ChatTasksPage extends ChatRecordsPanelPageLayout {}
