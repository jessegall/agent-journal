<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Menus\Data\MenuItemData;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Enums\ChatTabSide;
use Domain\Chat\Http\Dialogs\ChatUsersDialog;
use Domain\Chat\Http\Menus\Actions\SetChatTabPinActionData;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Support\Str;

/**
 * What can be done with a chat, the same in the list of chats and on its page.
 */
final class ChatActionsData extends RecordActionsData
{
    /**
     * What a user who only reads along can do: add the chat to their favorites or remove it from them.
     */
    public static function forReader(InboxContract $chat, bool $isFavorite): self
    {
        return self::of([self::favoriteActionOf($chat, $isFavorite)]);
    }

    /**
     * What a user who takes part in the chat of another can do: all that its owner can, but not rename or delete it.
     */
    public static function forMember(InboxContract $chat, bool $isFavorite): self
    {
        if (! $chat->isListed()) {
            return self::forKept($chat);
        }

        return self::of([self::favoriteActionOf($chat, $isFavorite), self::usersActionOf($chat)])
            ->withForm(__('chat.pin_form.label'), self::pinFormOf($chat), new Some(Icon::Link))
            ->withAction(self::archivingOf($chat));
    }

    /**
     * Adding the chat to the viewer's favorites or removing it, inviting others, renaming it, pinning a link at its top
     * and moving it in or out of the archive, and Delete last.
     */
    public static function fromChat(InboxContract $chat, bool $isFavorite, int $stops): self
    {
        if (! $chat->isListed()) {
            return self::forKept($chat);
        }

        return self::of([self::favoriteActionOf($chat, $isFavorite), self::usersActionOf($chat)])
            ->withForm(__('core.frontend.words.rename'), self::renameFormOf($chat), new Some(Icon::Edit))
            ->withForm(__('chat.pin_form.label'), self::pinFormOf($chat), new Some(Icon::Link))
            ->withAction(self::archivingOf($chat))
            ->withDeleteAction(self::deleteOf($chat, $stops));
    }

    /**
     * What can be done with a chat that is out of the lists: invite others and pin a link.
     */
    private static function forKept(InboxContract $chat): self
    {
        return self::of([self::usersActionOf($chat)])
            ->withForm(__('chat.pin_form.label'), self::pinFormOf($chat), new Some(Icon::Link));
    }

    /**
     * Pins a record or a message at the top of the chat, with the words that say what is there.
     */
    public static function pinOf(string $inboxId, string $destination, string $text): PageActionData
    {
        $words = Str::limit($text, CreateChatPinData::TEXT_LIMIT - 1, '…');

        return PageActionData::ofCommand(__('chat.pin.pin_label'), CreateChatPinCommand::class, $inboxId, [
            'destination' => $destination,
            'text' => $words,
        ])->withIcon(Icon::Pin)->adding(self::pinsListOf($inboxId), $words);
    }

    /**
     * The key of the list of pins of the chat, where a pin that is being added shows at once.
     */
    public static function pinsListOf(string $inboxId): string
    {
        return "pins:{$inboxId}";
    }

    /**
     * The actions for the chat's tab: pinning it, closing it and closing the tabs around it.
     *
     * @param  InboxContract  $chat
     * @param  bool  $isPinned
     * @param  list<string>  $tabIds  the chats of the viewer's tabs, in their order
     * @return list<MenuItemData>
     */
    public static function tabActionsOf(InboxContract $chat, bool $isPinned, array $tabIds): array
    {
        $closing = [];

        foreach (ChatTabSide::cases() as $side) {
            if ($side->closedAmong($tabIds, $chat->id) !== []) {
                $closing[] = MenuItemData::fromPageActionData(self::closeTabsOf($chat, $side));
            }
        }

        return [
            self::pinItemOf($chat, $isPinned),
            MenuItemData::fromPageActionData(self::closeTabOf($chat)),
            ...$closing,
        ];
    }

    /**
     * Pins the chat's tab, or takes the pin off.
     */
    private static function pinItemOf(InboxContract $chat, bool $isPinned): MenuItemData
    {
        $text = $isPinned ? 'chat.chat_actions.unpin_tab' : 'chat.chat_actions.pin_tab';
        $command = $isPinned ? UnpinChatCommand::class : PinChatCommand::class;
        $label = __($text);
        $page = PageActionData::ofCommand($label, $command, $chat->id, ReaderActionAddress::QUIET);

        $action = SetChatTabPinActionData::from([
            'page' => $page,
            'isPinned' => ! $isPinned,
        ]);

        return MenuItemData::action($label, $label, $action, Icon::Pin);
    }

    /**
     * Closes this tab until the viewer opens the chat again.
     */
    private static function closeTabOf(InboxContract $chat): PageActionData
    {
        $label = __('chat.chat_actions.close_tab');

        return PageActionData::post($label, route('chats.close', $chat->id))->withIcon(Icon::Close);
    }

    /**
     * Closes the viewer's tabs on one side of this one, the others or all of them.
     */
    private static function closeTabsOf(InboxContract $chat, ChatTabSide $side): PageActionData
    {
        $icon = $side === ChatTabSide::Others ? Icon::Tab : Icon::Close;

        $label = match ($side) {
            ChatTabSide::Others => __('chat.chat_actions.close_other_tabs'),
            ChatTabSide::Left => __('chat.chat_actions.close_left_tabs'),
            ChatTabSide::Right => __('chat.chat_actions.close_right_tabs'),
            ChatTabSide::All => __('chat.chat_actions.close_all_tabs'),
        };

        return PageActionData::post($label, route('chats.closeTabs', [$chat->id, $side->value]))
            ->withIcon($icon);
    }

    /**
     * Adds the chat to the viewer's favorites, or removes it from them.
     */
    private static function favoriteActionOf(InboxContract $chat, bool $isFavorite): PageActionData
    {
        if ($isFavorite) {
            return PageActionData::ofCommand(
                __('chat.chat_actions.remove_from_favorites'),
                RemoveFavoriteChatCommand::class,
                $chat->id,
                ReaderActionAddress::QUIET,
            )->withIcon(Icon::Favorite);
        }

        return PageActionData::ofCommand(
            __('chat.chat_actions.add_to_favorites'),
            AddFavoriteChatCommand::class,
            $chat->id,
            ReaderActionAddress::QUIET,
        )->withIcon(Icon::Favorite);
    }

    /**
     * Opens who the chat is shared with.
     */
    private static function usersActionOf(InboxContract $chat): PageActionData
    {
        return PageActionData::dialog(
            __('chat.users.label'),
            DialogReferenceData::forRecord(ChatUsersDialog::class, $chat->id),
        )->withIcon(Icon::Users);
    }

    /**
     * The form that gives the chat another name, filled with the one it has.
     */
    private static function renameFormOf(InboxContract $chat): CreationFormData
    {
        $address = ReaderActionAddress::of(RenameInboxCommand::class, $chat->id, [
            'notice' => __('chat.chat_actions.renamed'),
        ]);

        return CreationFormData::rename(DialogReferenceData::to(self::class), $chat->label, 'label', $address);
    }

    /**
     * The form that pins a web address at the top of the chat.
     */
    private static function pinFormOf(InboxContract $chat): CreationFormData
    {
        return CreationFormData::of(
            DialogReferenceData::to(CreateChatPinCommand::class),
            __('chat.pin_form.label'),
            [
                CreationFieldData::text('destination', __('chat.pin_form.link_label'), 'https://example.com'),
                CreationFieldData::text('text', __('chat.pin_form.text_label'), __('chat.pin_form.text_placeholder')),
            ],
            __('chat.pin_form.submit'),
            ReaderActionAddress::of(CreateChatPinCommand::class, $chat->id),
        );
    }

    /**
     * Archive for an active chat, Unarchive for one in the archive.
     */
    public static function archivingOf(InboxContract $chat): PageActionData
    {
        if ($chat->isArchived) {
            return PageActionData::ofCommand(
                __('chat.chat_actions.unarchive'),
                UnarchiveInboxCommand::class,
                $chat->id,
                ['notice' => __('chat.chat_actions.unarchived')],
            )->withIcon(Icon::Records);
        }

        return PageActionData::ofCommand(
            __('chat.chat_actions.archive'),
            ArchiveInboxCommand::class,
            $chat->id,
            ['notice' => __('chat.chat_actions.archived')],
        )->withIcon(Icon::Records);
    }

    /**
     * Delete, after asking, as the chat and its messages cannot be brought back.
     */
    private static function deleteOf(InboxContract $chat, int $stops): PageActionData
    {
        $notice = ['notice' => __('chat.chat_actions.deleted')];
        $line = __('chat.chat_actions.delete_line');

        if ($stops > 0) {
            $stop = trans_choice('chat.chat_actions.delete_stops_agent', $stops);
            $line = "{$stop} {$line}";
        }

        return PageActionData::ofCommand(
            __('core.frontend.words.delete'),
            DeleteInboxCommand::class,
            $chat->id,
            $notice,
        )
            ->withIcon(Icon::Delete)
            ->withConfirm(__('chat.chat_actions.delete_question', ['name' => $chat->label]))
            ->withConfirmLine($line)
            ->asDangerous()
            ->removing($chat->id);
    }
}
