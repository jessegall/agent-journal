<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Adds Copy reference to the menu of a task: its number as a chat names it, which stays right after a move.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class TaskReferenceMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $reference = RecordReference::findInText($request->subject)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Task::class));

        foreach ($reference as $record) {
            foreach (Task::findById($record->id) as $task) {
                $action = CopyTextMenuActionData::from([
                    'text' => __('tasks.menus.reference_extension.add_to.text', ['number' => $task->number]),
                ]);

                $copy = MenuItemData::action('copy-reference', __('tasks.actions.copy_reference'), $action, Icon::Copy);

                return $menu->withGroup(MenuGroupData::items('reference', [$copy]));
            }
        }

        return $menu;
    }
}
