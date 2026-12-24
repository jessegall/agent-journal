<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Data\PanelItemSettingData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use App\Http\Enums\ReaderMark;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Http\Menus\TaskPriorityMenu;
use Domain\Tasks\Models\Task;

/**
 * The priority and the complexity of a task as settings a user chooses, on its reader and on its line in a list.
 */
final class TaskSettings
{
    /**
     * The hardest a task can be.
     */
    private const int HARDEST = 5;

    /**
     * The four priorities, highest first, the one nearest to the task's own marked.
     */
    public static function priorityOf(Task $task): ReaderSettingData
    {
        $current = TaskPriority::nearestTo($task->priority);
        $choices = [];

        foreach (array_reverse(TaskPriority::cases()) as $priority) {
            $choices[] = self::choiceOf(
                $task,
                'priority',
                $priority->value,
                $priority->label(),
                $priority === $current,
            );
        }

        return ReaderSettingData::from([
            'title' => __('tasks.reader.priority'),
            'choices' => $choices,
            'mark' => ReaderMark::Priority,
        ]);
    }

    /**
     * The priority of the task on its line in a list, whose menu reads the others when it opens.
     */
    public static function priorityOnLineOf(Task $task): PanelItemSettingData
    {
        $current = TaskPriority::nearestTo($task->priority);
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
     * The complexities from the easiest, each with what it means, the task's own marked; none is marked while nobody
     * chose one.
     */
    public static function complexityOf(Task $task): ReaderSettingData
    {
        $choices = [];

        foreach (range(1, self::HARDEST) as $complexity) {
            $label = __("tasks.complexity.label.{$complexity}");
            $isCurrent = $task->complexity->select($complexity)->isDefined();
            $choice = self::choiceOf($task, 'complexity', $complexity, $label, $isCurrent);

            $choices[] = $choice->atLevel($complexity, new Some(__("tasks.complexity.line.$complexity")));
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
        Task $task,
        string $field,
        int $value,
        string $label,
        bool $isCurrent,
    ): ReaderChoiceData {
        $action = PageActionData::ofCommand($label, UpdateTaskCommand::class, $task->id, [$field => $value]);

        return ReaderChoiceData::ofAction($action, $isCurrent)->atLevel($value);
    }
}
