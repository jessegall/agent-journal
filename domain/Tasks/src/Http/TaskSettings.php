<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PanelItemSettingData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderPillData;
use App\Http\Data\ReaderSettingData;
use App\Http\Enums\ReaderMark;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Dto\DecidedPriority;
use Domain\Tasks\Enums\TaskComplexity;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Http\Menus\TaskPriorityMenu;
use Domain\Tasks\Models\Task;

/**
 * The priority and the complexity of a task as settings a user chooses, on its reader and on its line in a list.
 */
final class TaskSettings
{
    /**
     * The four priorities, highest first, the one nearest to the task's own marked.
     */
    public static function priorityOf(Task $task): ReaderSettingData
    {
        foreach ($task->decidedPriority() as $decided) {
            return self::lockedPriorityOf($decided);
        }

        return self::prioritiesOf($task->id, $task->priority);
    }

    /**
     * The priorities a user chooses from for the task with the id, the one nearest to the given one marked.
     */
    public static function prioritiesOf(string $taskId, int $chosen): ReaderSettingData
    {
        $current = TaskPriority::nearestTo($chosen);
        $choices = [];

        foreach (array_reverse(TaskPriority::cases()) as $priority) {
            $choices[] = self::choiceOf(
                $taskId,
                'priority',
                $priority->value,
                $priority->label(),
                $priority === $current,
            );
        }

        return self::prioritySettingOf($choices);
    }

    /**
     * The decided priority of a task as a pill: locked, and a link to the record that decides it.
     */
    public static function pillOf(DecidedPriority $decided): ReaderPillData
    {
        return ReaderPillData::from([
            'title' => __('tasks.reader.priority'),
            'actions' => [PageActionData::visit($decided->line, $decided->address)],
            'value' => TaskPriority::nearestTo($decided->priority)->label(),
            'detail' => $decided->decider,
            'icon' => Icon::Lock,
        ]);
    }

    /**
     * The priority of the task on its line in a list, whose menu reads the others when it opens.
     */
    public static function priorityOnLineOf(Task $task): PanelItemSettingData
    {
        $current = TaskPriority::nearestTo($task->priorityThatCounts());
        $menu = MenuReferenceData::to(TaskPriorityMenu::class, $task->id);

        return PanelItemSettingData::from([
            'title' => __('tasks.reader.priority'),
            'mark' => ReaderMark::Priority,
            'label' => $current->label(),
            'level' => $current->value,
            'menu' => $menu,
        ]);
    }

    /**
     * The one priority a task with a decided one has, which opens the record that decides it.
     */
    private static function lockedPriorityOf(DecidedPriority $decided): ReaderSettingData
    {
        $priority = TaskPriority::nearestTo($decided->priority);
        $action = PageActionData::visit($priority->label(), $decided->address);
        $choice = ReaderChoiceData::ofAction($action, true)->atLevel($priority->value, new Some($decided->line));

        return self::prioritySettingOf([$choice]);
    }

    /**
     * The priority setting with the choices.
     *
     * @param  list<ReaderChoiceData>  $choices
     * @return ReaderSettingData
     */
    private static function prioritySettingOf(array $choices): ReaderSettingData
    {
        return ReaderSettingData::from([
            'title' => __('tasks.reader.priority'),
            'choices' => $choices,
            'mark' => ReaderMark::Priority,
        ]);
    }

    /**
     * The complexities from the easiest, each with what it means, the task's own marked; none is marked while nobody
     * chose one.
     */
    public static function complexityOf(Task $task): ReaderSettingData
    {
        return self::complexitiesOf($task->id, $task->complexity);
    }

    /**
     * The complexities a user chooses from for the task with the id, the chosen one marked.
     *
     * @param  string  $taskId
     * @param  Option<int>  $chosen
     * @return ReaderSettingData
     */
    public static function complexitiesOf(string $taskId, Option $chosen): ReaderSettingData
    {
        $choices = [];

        foreach (TaskComplexity::cases() as $complexity) {
            $number = $complexity->value;
            $isCurrent = $chosen->select($number)->isDefined();
            $choice = self::choiceOf($taskId, 'complexity', $number, $complexity->label(), $isCurrent);

            $choices[] = $choice->atLevel($number, new Some($complexity->line()));
        }

        return ReaderSettingData::from([
            'title' => __('tasks.reader.complexity'),
            'choices' => $choices,
            'mark' => ReaderMark::Complexity,
        ]);
    }

    /**
     * A choice that gives the task the value.
     */
    private static function choiceOf(
        string $taskId,
        string $field,
        int $value,
        string $label,
        bool $isCurrent,
    ): ReaderChoiceData {
        $action = PageActionData::ofCommand($label, UpdateTaskCommand::class, $taskId, [$field => $value]);

        return ReaderChoiceData::ofAction($action, $isCurrent)->atLevel($value);
    }
}
