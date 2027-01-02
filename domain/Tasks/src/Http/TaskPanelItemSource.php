<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ReaderStateData;
use App\Http\Support\PanelListEntry;
use App\Http\Support\RecordBadgeReader;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatAgents;
use Domain\Chat\Contracts\ChatAwareItemSource;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Tasks\Data\TaskPanelItemData;
use Domain\Tasks\Dto\ChatFocus;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskUserNeeds;
use Illuminate\Database\Eloquent\Collection;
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

    public function __construct(
        private ChatFocusReader $focus,
        private TaskUserNeeds $needs,
        private ChatAgents $agents,
        private ChatTaskSource $source,
        private RecordBadgeReader $badges,
    ) {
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
        $badgeEvents = array_map(DataResolver::broadcastNameOf(...), $this->badges->reloadSignals(Task::class));

        return [...$this->focus->changeEventsIn($inboxId), ...$badgeEvents];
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

        foreach ($this->inboxId as $inboxId) {
            $tasks = $this->withoutOtherHomes($inboxId, $tasks, $focus);
        }

        $this->needs->load($tasks);

        $badges = $this->badges->badgesOf(Task::class, array_column($tasks->all(), 'id'));

        foreach ($tasks as $task) {
            $facts = $task->getAttributes();

            $facts['counted'] = $task->priorityThatCounts();
            $facts['needsUser'] = $task->needsUser();
            $facts['badges'] = array_column($badges[$task->id], 'label');

            foreach (Option::fromArraysValue($focus, $task->id) as $held) {
                $facts['focus'] = [$held->since->getOrElse('unknown'), $held->isWorking];
            }

            $entries[] = new PanelListEntry($task->id, $facts, new Some($task->status->group()));
        }

        return $entries;
    }

    /**
     * Keeps focus and tasks without a holder who belongs to another chat.
     *
     * @param  string  $inboxId
     * @param  Collection<int, Task>  $tasks
     * @param  array<string, ChatFocus>  $focus
     * @return Collection<int, Task>
     */
    private function withoutOtherHomes(string $inboxId, Collection $tasks, array $focus): Collection
    {
        $holders = [];

        foreach ($tasks as $task) {
            if (isset($focus[$task->id])) {
                continue;
            }

            foreach ($task->holder_actor_id as $holderId) {
                $holders[$task->id] = $holderId;
            }
        }

        $homes = $this->agents->homeInboxIdsOf(array_values(array_unique($holders)));

        if ($homes === []) {
            return $tasks;
        }

        $own = array_fill_keys($this->source->ownIdsIn($inboxId), true);

        return $tasks->reject(self::isHeldElsewhere(?, $holders, $homes, $own, $inboxId));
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
        $badges = $this->badges->badgesOf(Task::class, array_column($tasks->all(), 'id'));
        $items = [];

        foreach ($tasks as $task) {
            $item = TaskPanelItemData::fromTask($task);
            $item = TaskListFacts::badged($item, $badges[$task->id]);

            foreach (Option::fromArraysValue($focus, $task->id) as $held) {
                $item = TaskPanelItemData::inFocus($item, $held);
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

    /**
     * Whether the holder of the task has its home in another chat, or has none and the task is not one of this chat.
     *
     * @param  Task  $task
     * @param  array<string, string>  $holders
     * @param  array<string, Option<string>>  $homes
     * @param  array<string, bool>  $own
     * @param  string  $inboxId
     * @return bool
     */
    private static function isHeldElsewhere(
        Task $task,
        array $holders,
        array $homes,
        array $own,
        string $inboxId,
    ): bool {
        if (! isset($holders[$task->id], $homes[$holders[$task->id]])) {
            return false;
        }

        $home = $homes[$holders[$task->id]];
        $isOfAnother = ! isset($own[$task->id]);

        return $home->map(static fn (string $id): bool => $id !== $inboxId)->getOrElse($isOfAnother);
    }
}
