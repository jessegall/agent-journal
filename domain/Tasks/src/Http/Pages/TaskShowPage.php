<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Tasks\Data\TimelineData;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\Requests\TaskShowRequest;
use Domain\Tasks\Http\Resolvers\TaskMessagesResolver;
use Domain\Tasks\Http\Resolvers\TaskTimelineResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One task beside the list, with its outcome, its brief and its log by day. Opening it changes nothing.
 */
#[TypeScript]
#[PageRequest(TaskShowRequest::class)]
#[Route('/tasks/{task}', 'tasks.show')]
final class TaskShowPage extends TasksPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    /**
     * The path of the task's own reader.
     */
    public const string READER = 'components/reader/TaskReader';

    #[Hidden, FromContainer(TaskRequest::class)]
    public TaskRequest $request;

    #[RecordReader(TaskRequest::class)]
    public LiveProp|RecordReaderData $reader;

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

    /**
     * The task's own reader, with its log as a timeline in the main column.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent(self::READER);
    }
}
