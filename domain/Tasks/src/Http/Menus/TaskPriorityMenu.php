<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Menus;

use App\Engine\Options\Option;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Tasks\Http\TaskSettings;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The priorities to choose for a task on its line in a list; none for a task that is gone.
 */
#[ContextMenu(self::KEY)]
final readonly class TaskPriorityMenu implements LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'tasks.priority';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return Task::shownQuery()->whereKey($request->subject)->option()->map(self::menuOf(...));
    }

    /**
     * The menu with the priorities of the task.
     */
    private static function menuOf(Task $task): MenuData
    {
        return MenuData::ofSetting(self::KEY, $task->id, TaskSettings::priorityOf($task));
    }
}
