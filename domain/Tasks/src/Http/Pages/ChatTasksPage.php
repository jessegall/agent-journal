<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\EndedNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Tasks\Data\CurrentTaskData;
use Domain\Tasks\Http\Requests\ChatTasksRequest;
use Domain\Tasks\Http\Resolvers\CurrentTaskResolver;
use Domain\Tasks\Models\Task;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * One chat with the tasks linked to it listed in the panel beside it, and what its agent works on now above them.
 */
#[TypeScript]
#[ListsRecords(Task::class, 'tasks.show')]
#[PageRequest(ChatTasksRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatTasksPanel')]
#[ChildScreen('tasks', 'chats.tasks', 'tasks.chat_panel.label', Icon::Todos, 60)]
#[EmptyNotice('tasks.chat_panel.empty_notice.title', 'tasks.chat_panel.empty_notice.text')]
#[EndedNotice('tasks.chat_panel.ended_notice.title', 'tasks.chat_panel.ended_notice.text')]
final class ChatTasksPage extends ChatRecordsPanelPageLayout
{
    /**
     * The task the agent of the chat works on now, above the list; none while it has none started.
     *
     * @var LiveProp|Option<CurrentTaskData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.CurrentTaskData::class.'>')]
    public LiveProp|Option $currentTask {
        get => DataResolver::liveReadWithLateEvents(
            $this->currentTasks->resolve(...),
            $this->currentTasks->reloadEvents(...),
        );
    }

    #[Hidden, FromContainer(CurrentTaskResolver::class)]
    public CurrentTaskResolver $currentTasks;
}
