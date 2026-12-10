<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts\Tasks;

use App\Http\Attributes\DataResolver;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\ListPage\ProjectItemLabel;
use App\Http\ListPage\Search\TitleSearch;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\CreationFieldData;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Enums\TaskListFilter;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskCanDraftDataResolver;
use Domain\Tasks\Http\Pages\Tasks\TaskDependenciesPage;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Tasks page: every task, searched, filtered by whether it is open or done and paged, what a new task may be, and
 * the task open beside the list when one is.
 *
 * @extends ListPageLayout<Task>
 *
 * @deprecated
 */
#[TypeScript]
abstract class TasksPageLayout extends ListPageLayout
{
    public const string COMPONENT = 'tasks/Index';

    private const string NEW_TASK = 'task';

    #[Hidden, FromContainer(TitleSearch::class)]
    public TitleSearch $search;

    /**
     * The tasks page, with what it reads the tasks from.
     *
     * @param  bool  $canDraft  Whether an agent can plan a new task after asking a few questions.
     */
    public function __construct(
        #[Hidden, DataResolver(TaskCanDraftDataResolver::class)]
        public readonly bool $canDraft,
        #[Hidden, FromContainer(TaskSource::class)]
        public readonly TaskSource $tasks,
        #[Hidden, FromContainer(ProjectItemLabel::class)]
        public readonly ProjectItemLabel $projectLabels,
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

    protected function itemsOf(Collection $items): array
    {
        $tasks = new EloquentCollection($items->all());

        return array_map($this->itemOf(...), $this->tasks->cardsOfTasks($tasks));
    }

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::TasksList)];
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

    protected function searchLabel(): string
    {
        return 'Search tasks';
    }

    protected function searchProvider(): TitleSearch
    {
        return $this->search;
    }

    protected function filterType(): string
    {
        return TaskListFilter::class;
    }

    private function itemOf(TaskCard $card): ListPageItemData
    {
        $focusedBy = $card->execution?->focusedBy->getOrElse(null);
        $focus = $focusedBy === null ? '' : " · In focus of {$focusedBy}";
        $address = route(TaskDependenciesPage::ROUTE, ['task' => $card->number], false);
        $href = $this->keepingListQuery($address);
        $standing = "{$card->status->standingWord()}{$focus}";
        $line = $this->projectLabels->lineFor($card->owner, $standing);

        $key = (string) $card->number;
        $label = "Task {$card->number} · {$card->title}";

        return ListPageItemData::link($key, $label, $line, $href, Icon::Tasks);
    }
}
