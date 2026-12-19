<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Http\DockForm;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Adds Dock in chat to the menu of a record whose card offers it, offering the viewer's chats.
 */
final readonly class DockMenuExtension implements MenuExtension
{
    use ResolvesDock;

    public function __construct(
        private RecordCardRegistry $cards,
        private InboxesApi $inboxes,
        private DriverRunStore $runs,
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
        $record = RecordReference::findInText($request->subject)->filter($this->cards->isOfferedForDock(...));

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
     * The viewer's chats the record can be docked in: those that hold its mark, for a record that belongs to its chat,
     * and only the chat of its run for a command.
     *
     * @param  MenuRequest  $request
     * @param  RecordReference  $record
     * @return list<CreationOptionData>
     */
    private function chatsOf(MenuRequest $request, RecordReference $record): array
    {
        $inboxes = $this->inboxes->findMany(InboxFilters::forActor($request->actor)->matching(ArchiveFilter::Active));
        $dockRestriction = $this->restrictionOf($this->cards, $this->runs, $record);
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
    private static function optionOf(InboxContract $inbox): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $inbox->id,
            'label' => $inbox->label,
        ]);
    }

    /**
     * Dock in chat, greyed out because the viewer has no chat.
     */
    private static function unavailableGroup(): MenuGroupData
    {
        $dialog = DialogReferenceData::to(CreateDockItemCommand::class);
        $action = PageActionData::dialog(__('chat.dock_form.label'), $dialog);
        $item = MenuItemData::fromPageActionData($action)->withDisabledReason(__('chat.dock_form.no_chats'));

        return MenuGroupData::items($dialog->key, [$item]);
    }
}
