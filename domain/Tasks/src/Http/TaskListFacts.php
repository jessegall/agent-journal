<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ListBadgeData;
use App\Http\Data\ListFactsData;
use App\Http\Data\PanelItemData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Models\Task;

/**
 * The second line of a task in a list: its priority, who has it and its badges.
 */
final class TaskListFacts
{
    /**
     * The facts of the task, followed by the words.
     *
     * @param  Task  $task
     * @param  Option<string>  $words
     * @return ListFactsData
     */
    public static function of(Task $task, Option $words = new None()): ListFactsData
    {
        $assigneeLabel = $task->holderName();

        $assignee = Option::fromValue($task->holder)
            ->filter(static fn (): bool => $task->holding->isNot(TaskHolding::Lost))
            ->map(static fn (): string => $assigneeLabel);

        return new ListFactsData(TaskSettings::priorityOnLineOf($task), $assignee, $assigneeLabel, words: $words);
    }

    /**
     * The item of a task with those badges beside its facts.
     *
     * @param  PanelItemData  $item
     * @param  list<ListBadgeData>  $badges
     * @return PanelItemData
     */
    public static function badged(PanelItemData $item, array $badges): PanelItemData
    {
        foreach ($item->facts as $facts) {
            return $item->withFacts($facts->withBadges($badges));
        }

        return $item;
    }
}
