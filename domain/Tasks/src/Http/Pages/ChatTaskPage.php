<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ReaderSectionData;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Domain\Tasks\Data\TimelineData;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Http\Requests\ChatTaskShowRequest;
use Domain\Tasks\Http\Resolvers\TaskMessagesResolver;
use Domain\Tasks\Http\Resolvers\TaskTimelineResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a task of it read in the panel beside it, with its log.
 */
#[TypeScript]
#[SharedTab(ChatTasksPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatTaskPanel')]
#[ChildAddress('tasks/{record}', 'chats.tasks.show')]
#[PageRequest(ChatTaskShowRequest::class)]
final class ChatTaskPage extends ChatRecordPanelPageLayout
{
    /**
     * The messages the task comes from.
     */
    #[DataResolver(TaskMessagesResolver::class)]
    public ClosureLazy|ReaderSectionData $messages;

    /**
     * The task's log grouped by day, read again after each event of a task.
     */
    #[DataResolver(TaskTimelineResolver::class, reloadSignals: [TaskEvent::class])]
    public LiveProp|TimelineData $timeline;
}
