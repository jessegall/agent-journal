<?php

declare(strict_types=1);

namespace Domain\Code\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Projects\Models\Project;
use Override;

/**
 * Adds Code to the leading actions of a project: its files in the editor.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class ProjectCodeMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $project = RecordReference::findInText($request->subject)->filter(self::isProject(...));

        foreach ($project as $record) {
            $href = route('code.project', ['project' => $record->id]);

            $action = PageActionData::visit(__('code.menu.open'), $href)->withIcon(Icon::Code);

            return $menu->withLeadingAction($action->iconWhenNarrow());
        }

        return $menu;
    }

    /**
     * Whether the record is a project.
     */
    private static function isProject(RecordReference $record): bool
    {
        return $record->isOf(Project::class);
    }
}
