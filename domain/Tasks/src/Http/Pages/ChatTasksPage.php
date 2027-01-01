<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\EndedNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Tasks\Http\Requests\ChatTasksRequest;
use Domain\Tasks\Models\Task;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the tasks of its agents listed in the panel beside it.
 */
#[TypeScript]
#[ListsRecords(Task::class, 'tasks.show')]
#[PageRequest(ChatTasksRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatTasksPanel')]
#[ChildScreen('tasks', 'chats.tasks', 'tasks.chat_panel.label', Icon::Todos, 60)]
#[EmptyNotice('tasks.chat_panel.empty_notice.title', new Some('tasks.chat_panel.empty_notice.text'))]
#[EndedNotice('tasks.chat_panel.ended_notice.title')]
final class ChatTasksPage extends ChatRecordsPanelPageLayout {}
