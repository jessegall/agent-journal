<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use App\Http\RecordCards\Contracts\RecordCardReader;
use App\Http\RecordCards\RecordCardRegistry;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Http\DockForm;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Adds Dock in chat to the menu of every record that has a card, offering the viewer's chats.
 */
final readonly class DockMenuExtension implements MenuExtension
{
    public function __construct(
        private RecordTypeRegistry $recordTypes,
        private RecordCardRegistry $recordCards,
        private RecordCardReader $cardReader,
        private InboxesApi $inboxes,
    ) {}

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
        $record = RecordReference::findInText($request->subject)->filter($this->hasCard(...));

        if ($record->isEmpty()) {
            return $menu;
        }

        $chats = $this->chatsOf($request, $record->get());

        if ($chats === []) {
            return $menu->withGroup(self::unavailableGroup());
        }

        return $menu->withForm(__('chat.dock_form.label'), DockForm::forRecord($request->subject, $chats));
    }

    /**
     * Whether the record's type has a card to dock.
     */
    private function hasCard(RecordReference $record): bool
    {
        return $this->recordTypes->findClassOf($record->type)->filter($this->recordCards->hasCard(...))->isDefined();
    }

    /**
     * The viewer's chats the record can be docked in: those that hold its mark, for a record that belongs to its chat.
     *
     * @param  MenuRequest  $request
     * @param  RecordReference  $record
     * @return list<CreationOptionData>
     */
    private function chatsOf(MenuRequest $request, RecordReference $record): array
    {
        $inboxes = $this->inboxes->forActor($request->actor);
        $marks = ChatMark::query()->holdingRecord($record)->get();
        $dockRestriction = DockRestriction::ofMarks($this->cardReader->showsOnlyWhereMarked($record), $marks);
        $chats = [];

        foreach ($inboxes as $inbox) {
            if ($dockRestriction->allows($inbox->id)) {
                $chats[] = self::optionOf($inbox);
            }
        }

        return $chats;
    }

    /**
     * The chat as an option of the form.
     */
    private static function optionOf(Inbox $inbox): CreationOptionData
    {
        return CreationOptionData::from(['value' => $inbox->id, 'label' => $inbox->label]);
    }

    /**
     * Dock in chat, greyed out because the viewer has no chat.
     */
    private static function unavailableGroup(): MenuGroupData
    {
        $action = PageActionData::dialog(__('chat.dock_form.label'), DockForm::DIALOG);
        $item = MenuItemData::fromPageActionData($action)->withDisabledReason(__('chat.dock_form.no_chats'));

        return MenuGroupData::items(DockForm::DIALOG, [$item]);
    }
}
