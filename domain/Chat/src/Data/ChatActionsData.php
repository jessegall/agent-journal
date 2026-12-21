<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Chat\Http\Dialogs\ChatPeopleDialog;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * What can be done with a chat, the same in the list of chats and on its page.
 */
final class ChatActionsData extends RecordActionsData
{
    /**
     * What a user who only reads along can do: add the chat to their favorites or remove it from them.
     */
    public static function forReader(InboxContract $chat): self
    {
        return self::of([self::favoriteActionOf($chat)]);
    }

    /**
     * Adding the chat to the viewer's favorites or removing it, inviting others, renaming it and moving it in or out of
     * the archive, and Delete last.
     */
    public static function fromChat(InboxContract $chat): self
    {
        return self::of([self::favoriteActionOf($chat), self::peopleActionOf($chat)])
            ->withForm(__('chat.chat_actions.rename'), self::renameFormOf($chat))
            ->withAction(self::archivingOf($chat))
            ->withDeleteAction(self::deleteOf($chat));
    }

    /**
     * What can be done with the viewer's tab of the chat: pin it or unpin it, close it, and close the other tabs.
     *
     * @param  InboxContract  $chat
     * @return list<PageActionData>
     */
    public static function tabActionsOf(InboxContract $chat): array
    {
        return [
            self::pinActionOf($chat),
            PageActionData::post(__('chat.chat_actions.close_tab'), route('chats.close', $chat->id)),
            PageActionData::post(__('chat.chat_actions.close_other_tabs'), route('chats.closeOthers', $chat->id)),
        ];
    }

    /**
     * Pins the chat's tab, or takes the pin off.
     */
    private static function pinActionOf(InboxContract $chat): PageActionData
    {
        if ($chat->isPinned()) {
            return PageActionData::post(__('chat.chat_actions.unpin_tab'), route('chats.unpin', $chat->id));
        }

        return PageActionData::post(__('chat.chat_actions.pin_tab'), route('chats.pin', $chat->id));
    }

    /**
     * Adds the chat to the viewer's favorites, or removes it from them.
     */
    private static function favoriteActionOf(InboxContract $chat): PageActionData
    {
        if ($chat->isFavorite()) {
            return PageActionData::post(
                __('chat.chat_actions.remove_from_favorites'),
                route('chats.unfavorite', $chat->id),
            );
        }

        return PageActionData::post(__('chat.chat_actions.add_to_favorites'), route('chats.favorite', $chat->id));
    }

    /**
     * Opens who the chat is shared with.
     */
    private static function peopleActionOf(InboxContract $chat): PageActionData
    {
        return PageActionData::dialog(
            __('chat.people.label'),
            DialogReferenceData::forRecord(ChatPeopleDialog::class, $chat->id),
        );
    }

    /**
     * The form that gives the chat another name, filled with the one it has.
     */
    private static function renameFormOf(InboxContract $chat): CreationFormData
    {
        $address = route('chats.rename', $chat->id);

        return CreationFormData::rename(DialogReferenceData::to(self::class), $chat->label, 'label', $address);
    }

    /**
     * Archive for an active chat, Unarchive for one in the archive.
     */
    private static function archivingOf(InboxContract $chat): PageActionData
    {
        if ($chat->isArchived) {
            return PageActionData::post(__('chat.chat_actions.unarchive'), route('chats.unarchive', $chat->id));
        }

        return PageActionData::post(__('chat.chat_actions.archive'), route('chats.archive', $chat->id));
    }

    /**
     * Delete, after asking, as the chat and its messages cannot be brought back.
     */
    private static function deleteOf(InboxContract $chat): PageActionData
    {
        return PageActionData::post(__('core.page_action.delete'), route('chats.delete', $chat->id))
            ->withConfirm(__('chat.chat_actions.delete_question'))
            ->withConfirmLine(__('chat.chat_actions.delete_line'));
    }
}
