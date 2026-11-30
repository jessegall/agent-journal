<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\Contracts\ProjectField;
use App\Http\Components\Layout\Contracts\ProjectRowLabel;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\List\ListPaging;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\CreationDialog;
use App\Http\Pages\Page;
use App\Navigation\Contracts\DraftProducers;
use App\Settings\Enums\ActionMethod;
use Domain\Tasks\Contracts\TaskResolver;
use Domain\Tasks\Data\TaskFiltersData;
use Domain\Tasks\Enums\TaskHolderFilter;
use Domain\Tasks\Enums\TaskStateGroup;
use Domain\Tasks\Values\TaskCard;
use Spatie\LaravelData\Optional;

/**
 * The tasks index as the shared list recipe: its header with the total, the search and Create task, the single-state
 * choices and All, the rows with the number first and the state last, numbered paging and the empty states; a task
 * opened beside it fills the reader and Back leads to the list as it was, with its state, search and page.
 */
final readonly class TasksIndex extends Page
{
    public function __construct(
        private TaskResolver $tasks,
        private DraftProducers $producers,
        private ProjectField $projectField,
        private ProjectRowLabel $projectLabel,
    ) {}

    /**
     * @param  list<Component>  $reader  the opened task's reader, none for the index address
     */
    public function of(TaskFiltersData $filters, array $reader): LayoutTree
    {
        $page = $this->tasks->list($filters->toDomain());
        $settled = $filters->onPage($page->page->number);

        $list = ListPage::build()
            ->title('Tasks')
            ->rows($page->cards, fn (TaskCard $card) => $this->rowOf($card, $settled))
            ->empty($this->emptyFor($settled))
            ->counting($page->total)
            ->filteredBy($this->choicesOf($settled))
            ->creatingWith($this->creation())
            ->paged(ListPaging::build()
                ->page($page->page->number)
                ->lastPage(max(1, (int) ceil($page->total / $page->page->size)))
                ->finish())
            ->withReader(LayoutBackData::build()
                ->href($this->addressOf($settled))
                ->label('Tasks')
                ->finish(), ...$reader);

        return $list->finish();
    }

    private function rowOf(TaskCard $card, TaskFiltersData $filters): LayoutRowData
    {
        [$word, $tone] = $card->status->badge();

        return LayoutRowData::build()
            ->key($card->id)
            ->label($card->title)
            ->href(route('tasks.task', ['task' => $card->number, ...$this->queryOf($filters)], false))
            ->isCurrent($filters->task === (string) $card->number)
            ->leading(
                [LayoutText::build()
                    ->key('number')
                    ->text((string) $card->number)
                    ->style(TextStyle::Muted)
                    ->finish()],
            )
            ->trailing(
                [
                    ...$this->focusBadgeOf($card),
                    ...$this->projectLabel->partsFor($card->owner),
                    LayoutText::build()->asBadge()->key('state')->text($word)->tone($tone)->finish(),
                ],
            )
            ->finish();
    }

    /**
     * The badge naming the agent whose focus the task is in; none when no agent has it in focus.
     *
     * @return list<Component>
     */
    private function focusBadgeOf(TaskCard $card): array
    {
        if ($card->execution === null) {
            return [];
        }

        return $card->execution->focusedBy
            ->map(fn (string $agent) => [LayoutText::build()
                ->asBadge()
                ->key('focus')
                ->text("In focus of {$agent}")
                ->tone(BadgeTone::Quiet)
                ->finish()])
            ->getOrElse([]);
    }

    private function choicesOf(TaskFiltersData $filters): Component
    {
        $chosen = $filters->state instanceof TaskStateGroup ? $filters->state->value : '';

        $rows = [
            ...array_map(
                fn (TaskStateGroup $group) => LayoutRowData::build()
                    ->key($group->value)
                    ->label(ucfirst($group->value))
                    ->query(['state' => $group->value, 'page' => ''])
                    ->isCurrent($chosen === $group->value)
                    ->finish(),
                TaskStateGroup::cases(),
            ),
            LayoutRowData::build()
                ->key('all')
                ->label('All')
                ->query(['state' => '', 'page' => ''])
                ->isCurrent($chosen === '')
                ->finish(),
        ];

        return LayoutCollection::build()->key('states')->style(CollectionStyle::Choices)->rows($rows)->finish();
    }

    private function emptyFor(TaskFiltersData $filters): EmptyListState
    {
        if ($filters->state instanceof TaskStateGroup || $filters->search !== null) {
            return $this->nothingMatches(
                'No task matches these filters.',
                'Show all tasks',
                ['state' => '', 'q' => '', 'page' => ''],
            );
        }

        return EmptyListState::build()
            ->title('No tasks yet')
            ->detail('A task is one piece of work an agent takes on, from start until it is tested.')
            ->icon('todos')
            ->actions([$this->creation('first', ActionStyle::Primary)])
            ->fillsPage(true)
            ->finish();
    }

    /**
     * Create task: a dialog with Title and Done when, sent to the registered task creation, offering the guided entry
     * only when a draft producer is registered for tasks.
     */
    private function creation(string $key = 'creation', ActionStyle $openerStyle = ActionStyle::Bordered): Component
    {
        $creation = CreationDialog::build()
            ->key($key)
            ->title('New task')
            ->confirmation('Task created')
            ->sendLabel('Create task')
            ->guidedNoun($this->producers->offersGuided('task') ? 'task' : Optional::create())
            ->guidedWay('Plan it with an agent')
            ->waysInHeader($key === 'creation')
            ->finish();

        return $this->creationDialog(
            $creation,
            LayoutAction::build()
                ->key('open')
                ->label('New task')
                ->action(LayoutActionData::build()->query([])->finish())
                ->style($openerStyle)
                ->finish(),
            LayoutFormData::build()
                ->method(ActionMethod::Post)
                ->href(route('tasks.create-task', [], false))
                ->isKeyed(true)
                ->finish(),
            [
                LayoutField::build()
                    ->key('title')
                    ->label('Title')
                    ->field(LayoutFieldData::build()->name('title')->finish())
                    ->style(FieldStyle::Text)
                    ->finish(),
                LayoutField::build()
                    ->key('brief')
                    ->label('Done when')
                    ->field(LayoutFieldData::build()->name('brief')->finish())
                    ->style(FieldStyle::Area)
                    ->finish(),
                ...$this->projectField->forProject(),
            ],
        );
    }

    /**
     * The list's address with the state, search and page it had, which a task opened from it carries back.
     */
    private function addressOf(TaskFiltersData $filters): string
    {
        return route('tasks.list', $this->queryOf($filters), false);
    }

    /**
     * @return array<string, string|int>
     */
    private function queryOf(TaskFiltersData $filters): array
    {
        return array_filter([
            'state' => $filters->state instanceof TaskStateGroup ? $filters->state->value : null,
            'q' => $filters->search,
            'page' => $filters->page > 1 ? $filters->page : null,
            'holder' => $filters->holder === TaskHolderFilter::Any ? null : $filters->holder->value,
        ], fn (mixed $value) => $value !== null);
    }
}
