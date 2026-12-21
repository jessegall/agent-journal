<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\Actions\CopyMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\EditMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\QuoteMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\ReactToMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\ReplyToMessageMenuActionData;
use Domain\Chat\Support\ChatAccess;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * The menu of one chat message: Reply, Quote and React, then Copy message with its exact text; none for a message that
 * is gone.
 */
#[ContextMenu(self::KEY)]
final readonly class MessageMenu implements LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.message';

    /**
     * The message group.
     */
    private const string MESSAGE_GROUP = 'message';

    /**
     * The clipboard group.
     */
    private const string CLIPBOARD_GROUP = 'clipboard';

    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ChatAccess $access,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $named = $this->inboxes->messageHeaders(MessageFilters::acrossInboxes()->only($request->subject));

        return Option::fromValue($named->first())
            ->filter(fn (MessageHeader $message): bool => $this->access->isOpenTo(
                $this->inboxes->memberActorIds($message->inboxId),
            ))
            ->map($this->ofMessage(...));
    }

    /**
     * The controls of the toolbar of every message: the same items as the menu, with the same actions, for the message the
     * toolbar belongs to. Someone who reads along can only copy it.
     *
     * @param  bool  $mayWrite
     * @return list<MenuItemData>
     */
    public static function controls(bool $mayWrite): array
    {
        if (! $mayWrite) {
            return [self::copy()];
        }

        return [self::reply(), self::quote(), self::copy(), self::react()];
    }

    /**
     * The menu of the message.
     */
    private function ofMessage(MessageHeader $message): MenuData
    {
        if (! $this->access->mayWrite($message->inboxId)) {
            $copy = MenuGroupData::items(self::CLIPBOARD_GROUP, [self::copy()]);

            return MenuData::forSubject(self::KEY, $message->id, [$copy])->withTime($message->createdAt);
        }

        $isOwn = $message->actorId === $this->current->actor()->actorId();

        $menu = MenuData::forSubject(self::KEY, $message->id, [
            MenuGroupData::items(self::MESSAGE_GROUP, [self::reply(), self::quote(), self::react()]),
            MenuGroupData::items(self::CLIPBOARD_GROUP, [self::copy()]),
            ...($isOwn ? self::ownGroups($message) : []),
        ]);

        return $menu->withTime($message->createdAt);
    }

    /**
     * What only the writer of a message can do with it: change it, and delete it after asking.
     *
     * @param  MessageHeader  $message
     * @return list<MenuGroupData>
     */
    private static function ownGroups(MessageHeader $message): array
    {
        $edit = MenuItemData::action(
            'edit',
            __('chat.message_menu.edit'),
            EditMessageMenuActionData::from([]),
            Icon::Lines,
        );

        $address = route('chats.messages.delete', ['inbox' => $message->inboxId, 'message' => $message->id]);
        $delete = PageActionData::post(__('core.page_action.delete'), $address)
            ->withConfirm(__('chat.message_menu.delete_question'))
            ->withConfirmLine(__('chat.message_menu.delete_line'));

        return [MenuGroupData::items('own', [$edit]), MenuGroupData::ofActions('delete', [$delete])];
    }

    /**
     * The item that writes a reply to the message.
     */
    private static function reply(): MenuItemData
    {
        return MenuItemData::action(
            'reply',
            __('chat.message_menu.reply'),
            ReplyToMessageMenuActionData::from([]),
            Icon::Reply,
        );
    }

    /**
     * The item that quotes the message.
     */
    private static function quote(): MenuItemData
    {
        return MenuItemData::action(
            'quote',
            __('chat.message_menu.quote'),
            QuoteMessageMenuActionData::from([]),
            Icon::Speech,
        );
    }

    /**
     * The item that copies the exact text of the message.
     */
    private static function copy(): MenuItemData
    {
        return MenuItemData::action(
            'copy',
            __('chat.message_menu.copy_message'),
            CopyMessageMenuActionData::from([]),
            Icon::Copy,
        );
    }

    /**
     * The item that opens one item per reaction the message can be given.
     */
    private static function react(): MenuItemData
    {
        $reactions = array_map(self::reactionItemOf(...), Reaction::cases());

        return MenuItemData::options('react', __('chat.message_menu.react'), $reactions, Icon::React);
    }

    /**
     * The item that gives the message the reaction.
     */
    private static function reactionItemOf(Reaction $reaction): MenuItemData
    {
        $action = ReactToMessageMenuActionData::from(['reaction' => $reaction->value]);

        return MenuItemData::action($reaction->value, $reaction->value, $action);
    }
}
