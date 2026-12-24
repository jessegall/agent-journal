<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Projects\Models\Project;
use Override;

/**
 * Adds Show tasks to the menu of a project: the tasks it is for.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class ProjectTasksMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $reference = RecordReference::findInText($request->subject)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Project::class));

        foreach ($reference as $project) {
            $action = PageActionData::visit(__('tasks.agent_tasks.show_tasks'), route('tasks.project', $project->id));

            return $menu->withGroup(MenuGroupData::ofActions('tasks', [$action]));
        }

        return $menu;
    }
}
