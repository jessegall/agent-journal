<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Data\ChatActionsData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Support\ChatAccess;
use Domain\Chat\Support\RecordCardRegistry;
use Illuminate\Http\Request;
use Override;

/**
 * Adds Pin at the top to the menu of a record opened from a chat the viewer may write in.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class PinMenuExtension implements MenuExtension
{
    /**
     * The part of an address that names its chat.
     */
    private const string CHAT_PARAMETER = 'inbox';

    public function __construct(
        private Request $request,
        private RecordCardRegistry $cards,
        private ChatAccess $access,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        foreach ($this->openChatId() as $inboxId) {
            foreach ($this->cardOf($request->subject) as $card) {
                $pin = ChatActionsData::pinOf($inboxId, $request->subject, $card->title);

                return $menu->withGroup(MenuGroupData::ofActions('pin', [$pin]));
            }
        }

        return $menu;
    }

    /**
     * The chat the menu is opened from; none outside a chat and in one the viewer only reads along in.
     *
     * @return Option<string>
     */
    private function openChatId(): Option
    {
        $inboxId = Option::fromValue((string) $this->request->route(self::CHAT_PARAMETER));

        return $inboxId->filter($this->access->mayWrite(...));
    }

    /**
     * The card of the record; none for a record without one, or one that belongs to the chat that made it.
     *
     * @param  string  $subject
     * @return Option<RecordCardData>
     */
    private function cardOf(string $subject): Option
    {
        foreach (RecordReference::findInText($subject)->filterNot($this->cards->showsOnlyWhereMarked(...)) as $record) {
            return Option::fromArraysValue($this->cards->cardsOf([$record]), $subject);
        }

        return new None();
    }
}
