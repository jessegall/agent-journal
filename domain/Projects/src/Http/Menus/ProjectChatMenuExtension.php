<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\ChatDomain;
use Domain\Projects\Models\Project;
use Override;

/**
 * Adds Start chat as the main action of a project: the page that starts a chat in it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ProjectChatMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $project = RecordReference::findInText($request->subject)->filter(self::isProject(...));

        foreach ($project as $record) {
            $href = route('chats.new', ['project' => $record->id]);

            return $menu->withLeadingAction(PageActionData::visit(__('projects.actions.start_chat'), $href));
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
