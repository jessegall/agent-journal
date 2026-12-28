<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Adds Dock in chat to the menu of a record whose card offers it, offering the chats the viewer writes in.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class DockMenuExtension implements MenuExtension
{
    public function __construct(
        private RecordCardRegistry $cards,
        private InboxesApi $inboxes,
        private RecordTypeRegistry $records,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $record = RecordReference::findInText($request->subject)->filter($this->cards->isOfferedForDock(...))
            ->filter($this->isOffered(...));

        if ($record->isEmpty()) {
            return $menu;
        }

        $filters = InboxFilters::writableBy($request->actor)->matching(ArchiveFilter::Active);
        $chats = $this->inboxes->findMany($filters)->map(self::optionOf(...))->values()->all();

        if ($chats === []) {
            return $menu->withGroup(self::unavailableGroup());
        }

        return $menu->withForm(__('chat.dock_form.label'), self::forRecord($request->subject, $chats));
    }

    /**
     * Whether others may open the record, as they may not open a draft.
     */
    private function isOffered(RecordReference $record): bool
    {
        return $this->records->findRecord($record)->isDefined();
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
        $dialog = self::dialog();
        $action = PageActionData::dialog(__('chat.dock_form.label'), $dialog);
        $item = MenuItemData::fromPageActionData($action)->withDisabledReason(__('chat.dock_form.no_chats'));

        return MenuGroupData::items($dialog->key, [$item]);
    }

    /**
     * The form for the record, with one chat to choose, the first chosen.
     *
     * @param  string  $record
     * @param  non-empty-list<CreationOptionData>  $chats
     * @return CreationFormData
     */
    private static function forRecord(string $record, array $chats): CreationFormData
    {
        $url = ReaderActionAddress::withoutRecord(CreateDockItemCommand::class, ['record' => $record]);
        $label = __('chat.dock_form.label');
        $firstChat = $chats[0]->value;

        $chat = CreationFieldData::choice(
            'inbox',
            __('chat.dock_form.chat_label'),
            $chats,
            Option::fromValue($firstChat),
        );

        return CreationFormData::of(self::dialog(), $label, [$chat], $label, $url);
    }

    /**
     * The dialog that docks a record in a chat.
     */
    private static function dialog(): DialogReferenceData
    {
        return DialogReferenceData::to(CreateDockItemCommand::class);
    }
}
