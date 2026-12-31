<?php

declare(strict_types=1);

namespace Domain\Tasks\Examples;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderAdditionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\ExampleAddress;
use App\Http\Examples\ExampleId;
use App\Http\Examples\ListPageExample;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\RecordMenu;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Data\TimelineData;
use Domain\Tasks\Data\TimelineEntryData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Http\TaskSettings;
use Override;

/**
 * The tasks page with the made-up work of a bakery.
 */
#[ExampleOf(TasksIndexPage::class)]
final class TasksExample extends ListPageExample
{
    public function __construct(ExampleAddress $address, private readonly ExampleTaskList $tasks)
    {
        parent::__construct($address);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        return array_map(self::itemOf(...), $this->tasks->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function landing(): ListLandingData
    {
        $open = $this->tasks->withStatus(TaskStatus::Open);
        $needing = array_values(array_filter($open, static fn (ExampleTask $task): bool => $task->needsUser));
        $next = array_values(array_filter($open, static fn (ExampleTask $task): bool => ! $task->needsUser));

        return ListLandingData::from([
            'line' => implode(' · ', [
                $this->countOf('tasks.landing.line.started', TaskStatus::Started),
                $this->countOf('tasks.landing.line.testing', TaskStatus::Testing),
                $this->countOf('tasks.landing.line.blocked', TaskStatus::Blocked),
                $this->countOf('tasks.landing.line.open', TaskStatus::Open),
            ]),
            'sections' => [
                $this->sectionOf(__('tasks.landing.waiting'), $needing),
                $this->sectionOf(__('tasks.landing.started'), $this->tasks->withStatus(TaskStatus::Started)),
                $this->sectionOf(__('tasks.landing.next'), $next),
                $this->sectionOf(__('tasks.landing.finished'), $this->tasks->withStatus(TaskStatus::Completed)),
            ],
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reader(): Option
    {
        return new Some(PageComponentData::ofPage(TaskShowPage::class, TaskShowPage::READER));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedPage(): Option
    {
        return new Some(TaskShowPage::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionsOf(string $key): Option
    {
        return $this->tasks->find($key)->map(
            static fn (ExampleTask $task): RecordActionsData => TaskActionsData::ofStatus($task->status, $task->id()),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openedValues(string $key): array
    {
        return $this->tasks->find($key)->map(self::valuesOf(...))->getOrElse([]);
    }

    /**
     * The values of the page of one task.
     *
     * @param  ExampleTask  $task
     * @return array<string, mixed>
     */
    private static function valuesOf(ExampleTask $task): array
    {
        $actions = TaskActionsData::ofStatus($task->status, $task->id());

        $about = ReaderAdditionData::from()
            ->withField(__('tasks.creation_forms.label.holder'), self::holderOf($task))
            ->withField(__('tasks.creation_forms.label.project'), __('tasks.example.project'));

        $settings = [
            TaskSettings::prioritiesOf($task->id(), TaskPriority::Normal->value),
            TaskSettings::complexitiesOf($task->id(), new None()),
        ];

        return [
            ...self::recordParts($task->id(), $actions, $settings, $about),
            'reader' => self::readerOf($task),
            'messages' => ReaderSectionData::from([
                'title' => __('tasks.reader.messages'),
                'lines' => [],
            ]),
            'timeline' => self::timelineOf($task),
        ];
    }

    /**
     * What the task says of itself.
     */
    private static function readerOf(ExampleTask $task): RecordReaderData
    {
        $meta = __('tasks.from_task.with_meta', ['number' => $task->number]);
        $waits = $task->waitLine()->map(static fn (string $line): array => [$line])->getOrElse([]);
        $waitLines = array_map(static fn (string $text): ReaderLineData => ReaderLineData::from(['text' => $text]), $waits);

        $outcomeLabel = $task->status->is(TaskStatus::Cancelled)
            ? __('tasks.reader_cancel_reason')
            : __('tasks.reader_result');

        return RecordReaderData::ofStatus($task->title(), Icon::Todos, $task->iconStatus(), $meta)
            ->withState(ReaderStateData::of($task->status->label(), $task->status->tone()))
            ->withMarkdownBody($task->brief())
            ->withBodyTitle(__('tasks.reader.brief'))
            ->withLeadingSectionWhenSet($outcomeLabel, $task->outcome())
            ->withSectionWhenSet(__('tasks.reader.waits'), $waitLines)
            ->withMenuReference(MenuReferenceData::to(RecordMenu::class, $task->id()))
            ->withTimeField(__('tasks.reader.added'), $task->addedAt)
            ->withTimeField(__('tasks.reader.changed'), $task->changedAt);
    }

    /**
     * The log of the task by day.
     */
    private static function timelineOf(ExampleTask $task): TimelineData
    {
        $writer = self::holderOf($task);

        $entries = array_map(static fn (ExampleTaskLog $log): TimelineEntryData => TimelineEntryData::of(
            ExampleId::of(str_replace('.', '-', $log->key)),
            $log->writtenAt,
            $writer,
            __("tasks.example.{$log->key}"),
            $log->isImportant,
        ), $task->logs);

        return TimelineData::builder()
            ->title(__('tasks.reader_log'))
            ->entries($entries)
            ->count(count($entries))
            ->hasImportant(false)
            ->isImportantOnly(false)
            ->nextLineCount(new None())
            ->importantLabel(__('tasks.reader.important'))
            ->importantOnlyLabel(__('tasks.reader.important_only'))
            ->emptyText(__('tasks.reader.empty_log'))
            ->build();
    }

    /**
     * The task as an item of the list.
     */
    private static function itemOf(ExampleTask $task): ListPageItemData
    {
        $label = __('tasks.list_item.from_task.label', [
            'number' => $task->number,
            'title' => $task->title(),
        ]);

        $standing = $task->needsUser ? __('tasks.landing.waiting') : self::holderOf($task);
        $line = implode(' · ', [$standing, $task->waitLine()->getOrElse(__('tasks.example.project'))]);

        return ListPageItemData::from([
            'key' => $task->id(),
            'label' => $label,
            'icon' => Icon::Todos,
        ])
            ->withLine($line)
            ->withIconStatus($task->iconStatus(), $task->status->label())
            ->withSection($task->status->group()->key);
    }

    /**
     * Who has the task, or that nobody does.
     */
    private static function holderOf(ExampleTask $task): string
    {
        return $task->holder->getOrElse(__('tasks.holder.anyone'));
    }

    /**
     * How many tasks have the status, in words.
     */
    private function countOf(string $words, TaskStatus $status): string
    {
        return __($words, ['count' => count($this->tasks->withStatus($status))]);
    }

    /**
     * A section of the landing page with a line for each task.
     *
     * @param  string  $title
     * @param  list<ExampleTask>  $tasks
     * @return ReaderSectionData
     */
    private function sectionOf(string $title, array $tasks): ReaderSectionData
    {
        return ReaderSectionData::counted($title, array_map($this->lineOf(...), $tasks));
    }

    /**
     * The task as a line of the landing page: its last log line or its outcome under it, or else its status.
     */
    private function lineOf(ExampleTask $task): ReaderLineData
    {
        $lastLog = Option::fromArraysValue($task->logs, 0)->map(
            static fn (ExampleTaskLog $log): string => __("tasks.example.{$log->key}"),
        );

        $line = __('tasks.landing.task_line', [
            'number' => $task->number,
            'detail' => $lastLog->orElse($task->outcome())->getOrElse($task->status->label()),
        ]);

        return ReaderLineData::withLineAndAction(
            $task->title(),
            $line,
            $this->open(__('tasks.landing.open'), $task->key),
        );
    }
}
