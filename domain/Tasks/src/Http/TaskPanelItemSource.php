<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Data\ReaderStateData;
use App\Http\Support\PanelListEntry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatAwareItemSource;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Tasks\Data\TaskPanelItemData;
use Domain\Tasks\Dto\ChatFocus;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskUserNeeds;
use Override;

/**
 * The tasks of a chat as the items of its Tasks tab, those in focus of an agent first.
 */
#[ForRecord(Task::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class TaskPanelItemSource implements ChatAwareItemSource
{
    /**
     * The chat whose tasks are listed; none outside a chat.
     *
     * @var Option<string>
     */
    private Option $inboxId;

    public function __construct(private ChatFocusReader $focus, private TaskUserNeeds $needs)
    {
        $this->inboxId = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inChat(string $inboxId): PanelItemSource
    {
        return clone ($this, ['inboxId' => new Some($inboxId)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changeEventsIn(string $inboxId): array
    {
        return $this->focus->changeEventsIn($inboxId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entriesOf(array $recordIds): array
    {
        $entries = [];

        $focus = $this->focusInChat();
        $places = array_flip(array_keys($focus));

        $tasks = Task::query()->forPanelList()->withDecidedPriorities()->findMany($recordIds)
            ->sortBy(static fn (Task $task): int => $places[$task->id] ?? count($places));

        $this->needs->load($tasks);

        foreach ($tasks as $task) {
            $facts = $task->getAttributes();

            $facts['counted'] = $task->priorityThatCounts();
            $facts['needsUser'] = $task->needsUser();

            foreach (Option::fromArraysValue($focus, $task->id) as $held) {
                $facts['focus'] = [$held->since->getOrElse('unknown'), $held->isWorking];
            }

            $entries[] = new PanelListEntry($task->id, $facts, new Some($task->status->group()));
        }

        return $entries;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $tasks = Task::query()->withDecidedPriorities()->withUserNeeds()->findMany($recordIds)
            ->load(['holder', 'lastLog'])
            ->sortBy(self::positionOf(...));

        $focus = $this->focusInChat();
        $items = [];

        foreach ($tasks as $task) {
            $item = TaskPanelItemData::fromTask($task);

            foreach (Option::fromArraysValue($focus, $task->id) as $held) {
                $item = TaskPanelItemData::inFocus($item, $task, $held);
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerStateOf(string $recordId): Option
    {
        return Task::findById($recordId)->map(self::stateOf(...));
    }

    /**
     * The tasks in focus in the chat, by their ids; none outside a chat.
     *
     * @return array<string, ChatFocus>
     */
    private function focusInChat(): array
    {
        return $this->inboxId->map($this->focus->focusIn(...))->getOrElse([]);
    }

    /**
     * The status of the task, in its tone.
     */
    private static function stateOf(Task $task): ReaderStateData
    {
        return ReaderStateData::of($task->status->label(), $task->status->tone());
    }

    /**
     * Where the task stands in its group: an open one by its priority and then its number, any other by its last change.
     *
     * @param  Task  $task
     * @return array{int, int}
     */
    private static function positionOf(Task $task): array
    {
        if ($task->status->is(TaskStatus::Open)) {
            return [-$task->priorityThatCounts(), $task->number];
        }

        return [0, -$task->lastChangeAt()->getTimestamp()];
    }
}
