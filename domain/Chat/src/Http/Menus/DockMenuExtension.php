<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\PageMemory;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Http\Dialogs\DockInChatDialog;
use Domain\Chat\Support\DockableRecordReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Adds Dock in chat to the menu of a record whose card offers it, greyed out for a viewer without a chat.
 */
#[ExtendsMenu(RecordMenu::KEY)]
#[Dialog(DockInChatDialog::class)]
final readonly class DockMenuExtension implements MenuExtension
{
    public function __construct(
        private DockableRecordReader $records,
        private InboxesApi $inboxes,
        private PageMemory $page,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        if ($this->records->find($request->subject)->isEmpty()) {
            return $menu;
        }

        $dialog = DialogReferenceData::forRecord(DockInChatDialog::class, $request->subject);
        $item = MenuItemData::fromPageActionData(PageActionData::dialog(__('chat.dock_form.label'), $dialog));

        if (! $this->hasChat($request->actor)) {
            $item = $item->withDisabledReason(__('chat.dock_form.no_chats'));
        }

        return $menu->withGroup(MenuGroupData::items($dialog->key, [$item]));
    }

    /**
     * Whether the viewer writes in any chat, asked once for a request.
     */
    private function hasChat(Actor $viewer): bool
    {
        $filters = InboxFilters::writableBy($viewer)->listed()->matching(ArchiveFilter::Active);

        return $this->page->remember(self::class.$viewer->actorId(), fn (): bool => $this->inboxes->exists($filters));
    }
}
