<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Menus;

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
use Domain\Notes\Models\Note;
use Override;

/**
 * Adds Copy text to the menu of a note, right after editing it.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class NoteTextMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        foreach (RecordReference::findInText($request->subject)->filter(self::isNote(...)) as $record) {
            foreach (Note::findById($record->id) as $note) {
                $action = CopyTextMenuActionData::from(['text' => $note->text]);
                $copy = MenuItemData::action('copy-text', __('notes.actions.copy_text'), $action, Icon::Copy);

                return $menu->withItemIn(MenuGroupData::RELATED, $copy);
            }
        }

        return $menu;
    }

    /**
     * Whether the menu is about a note.
     */
    private static function isNote(RecordReference $record): bool
    {
        return $record->isOf(Note::class);
    }
}
