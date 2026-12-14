<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\Actions\QuoteMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\ReactToMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\ReplyToMessageMenuActionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Override;
use PhpOption\Option;

/**
 * The menu of one chat message: Reply, Quote and React, then Copy message with its exact text; none for a message in a
 * chat the viewer is not shown.
 */
final readonly class MessageMenu implements ContextMenu, LazyMenu
{
    public const string KEY = 'chat.message';

    private const string MESSAGE_GROUP = 'message';

    private const string CLIPBOARD_GROUP = 'clipboard';

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->inboxes->shownMessageOf($request->actor, $request->subject)->map(self::ofMessage(...));
    }

    /**
     * The groups of the toolbar of every message, with the same keys, labels and icons and no message to act on.
     *
     * @return list<MenuItemData>
     */
    public static function controls(): array
    {
        $reactions = array_map(static fn (Reaction $reaction): MenuItemData => MenuItemData::options($reaction->value, $reaction->value, []), Reaction::cases());

        return [
            MenuItemData::options('reply', __('chat.message_menu.reply'), [], Icon::Reply),
            MenuItemData::options('quote', __('chat.message_menu.quote'), [], Icon::Speech),
            MenuItemData::options('copy', __('chat.message_menu.copy'), [], Icon::Copy),
            MenuItemData::options('react', __('chat.message_menu.react'), $reactions, Icon::React),
        ];
    }

    /**
     * The menu of the message.
     */
    private static function ofMessage(Message $message): MenuData
    {
        $reply = MenuItemData::action('reply', __('chat.message_menu.reply'), ReplyToMessageMenuActionData::from(['messageId' => $message->id]), Icon::Reply);
        $quote = MenuItemData::action('quote', __('chat.message_menu.quote'), QuoteMessageMenuActionData::from(['messageId' => $message->id]), Icon::Speech);
        $react = MenuItemData::options('react', __('chat.message_menu.react'), self::reactionsOf($message), Icon::React);
        $copy = MenuItemData::action('copy', __('chat.message_menu.copy_message'), CopyTextMenuActionData::from(['text' => $message->body]), Icon::Copy);

        return MenuData::forSubject(self::KEY, $message->id, [
            MenuGroupData::items(self::MESSAGE_GROUP, [$reply, $quote, $react]),
            MenuGroupData::items(self::CLIPBOARD_GROUP, [$copy]),
        ]);
    }

    /**
     * One item per reaction the message can be given.
     *
     * @param  Message  $message
     * @return list<MenuItemData>
     */
    private static function reactionsOf(Message $message): array
    {
        return array_map(static fn (Reaction $reaction): MenuItemData => self::reactionItemOf($message, $reaction), Reaction::cases());
    }

    /**
     * The item that gives the message the reaction.
     */
    private static function reactionItemOf(Message $message, Reaction $reaction): MenuItemData
    {
        $action = ReactToMessageMenuActionData::from(['messageId' => $message->id, 'reaction' => $reaction->value]);

        return MenuItemData::action($reaction->value, $reaction->value, $action);
    }
}
