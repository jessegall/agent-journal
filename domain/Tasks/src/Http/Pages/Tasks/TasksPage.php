<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\CreationFieldData;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Pages\ListPage\Search\TitleSearch;
use App\Projects\Contracts\ProjectRowLabel;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Enums\TaskListFilter;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskDraftOfferResolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskReaderResolver;
use Domain\Tasks\Http\View\TaskReaderView;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Repositories\TaskRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Tasks page: every task, searched, filtered by whether it is open or done and paged, what a new task may be, and
 * the task open beside the list when one is.
 *
 * @extends ListPage<Task>
 */
#[TypeScript]
final class TasksPage extends ListPage
{
    public const string COMPONENT = 'tasks/Index';

    private const string NEW_TASK = 'task';

    public function __construct(
        // Whether an agent can plan a new task after asking a few questions.
        #[Hidden, Resolver(TaskDraftOfferResolver::class)]
        public readonly bool $canDraft,
        #[Resolver(TaskReaderResolver::class)]
        public readonly TaskReaderView|Optional $reader,
        #[Hidden, FromContainer(TaskRepository::class)]
        public readonly TaskRepository $tasks,
        #[Hidden, FromContainer(ProjectRowLabel::class)]
        public readonly ProjectRowLabel $projectLabels,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Tasks';
    }

    protected function query(): Builder
    {
        return $this->tasks->query();
    }

    protected function rowsOf(Collection $items): array
    {
        $tasks = new EloquentCollection($items->all());

        return array_map($this->rowOf(...), $this->tasks->cardsOfTasks($tasks));
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Tasks,
            'No tasks yet',
            'A task is one piece of work an agent takes on, from start until it is tested.',
        );
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Tasks, 'Tasks', 'A task is one piece of work, for you or an agent. Choose one to read it.');
    }

    protected function actions(): PageActionSetData
    {
        $newTask = PageActionData::dialog('New task', self::NEW_TASK);

        $ways = [
            PageActionData::dialog('Write it yourself', self::NEW_TASK),
            PageActionData::draft('Plan it with an agent', self::NEW_TASK),
        ];

        $offered = $this->canDraft ? $ways : [];

        return PageActionSetData::led($newTask->withOptions($offered, 'More ways to make a task'));
    }

    protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::line('title', 'Title'),
            CreationFieldData::text('brief', 'Done when'),
        ];

        $url = route('tasks.create-task', absolute: false);
        $noun = $this->canDraft ? 'task' : null;

        $form = FormData::forRecord(self::NEW_TASK, 'New task', $url, $fields, 'Create task', 'Task created');

        return [$form->draftedAs($noun, 'Plan it with an agent')];
    }

    protected function selectedKey(): string|null
    {
        if ($this->reader instanceof TaskReaderView) {
            return $this->reader->task->number;
        }

        return null;
    }

    protected function searchLabel(): string
    {
        return 'Search tasks';
    }

    protected function searchProvider(): string
    {
        return TitleSearch::class;
    }

    protected function filterType(): string
    {
        return TaskListFilter::class;
    }

    private function rowOf(TaskCard $card): ListPageRowData
    {
        $focusedBy = $card->execution?->focusedBy->getOrElse(null);
        $focus = $focusedBy === null ? '' : " · In focus of {$focusedBy}";
        $address = route('tasks.task', ['task' => $card->number], false);
        $href = $this->keepingListQuery($address);
        $standing = "{$card->status->standingWord()}{$focus}";
        $line = $this->projectLabels->lineFor($card->owner, $standing);

        return new ListPageRowData(
            key: (string) $card->number,
            label: "Task {$card->number} · {$card->title}",
            line: $line,
            href: $href,
            icon: Icon::Tasks,
        );
    }
}
