<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\States\Concerns\HoldsItemsInHand;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The tasks an agent holds in hand, oldest first: the last one is the task in focus. It always holds one at least.
 *
 * @deprecated
 */
final class TasksInHand extends Data
{
    /**
     * @use HoldsItemsInHand<TaskInHand>
     */
    use HoldsItemsInHand;

    /**
     * @param  non-empty-list<TaskInHand>  $items
     */
    public function __construct(
        #[DataCollectionOf(TaskInHand::class)]
        public readonly array $items,
    ) {}

    /**
     * Whether the agent still holds the run of any of them.
     */
    public function isAnyHeldBy(string $agentId): bool
    {
        return array_any($this->items, fn (TaskInHand $task) => $task->isHeldBy($agentId));
    }

    /**
     * The tasks whose run the agent still holds, in the same order, when it holds one.
     */
    public function heldBy(string $agentId): self
    {
        return self::of(...array_filter($this->items, fn (TaskInHand $task) => $task->isHeldBy($agentId)));
    }
}
