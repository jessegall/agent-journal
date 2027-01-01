<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\ChatActionsData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Http\Menus\Actions\CopyMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\DeleteMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\EditMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\QuoteMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\ReactToMessageMenuActionData;
use Domain\Chat\Http\Menus\Actions\ReplyToMessageMenuActionData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Str;
use Override;

/**
 * The menu of one chat message: Reply, Quote and React, then Copy message with its exact text and Pin at the top; none for
 * a message that is gone.
 */
#[ContextMenu(self::KEY)]
final readonly class MessageMenu implements LazyMenu
{
    public const string KEY = 'chat.message';

    private const string MESSAGE_GROUP = 'message';

    /**
     * The start of a text up to the end of its first sentence.
     */
    private const string FIRST_SENTENCE = '/^.+?(?:[.!?…](?=\s|$)|$)/u';

    /**
     * The characters of a message its first sentence is looked for in.
     */
    private const int READ_CHARACTERS = 300;

    /**
     * The characters of a message the question to delete it shows.
     */
    private const int NAMED_CHARACTERS = 37;

    private const string CLIPBOARD_GROUP = 'clipboard';

    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ChatPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $filters = MessageFilters::all()->only($request->subject);
        $named = $this->inboxes->findMessages($filters, new MessageHeaders());

        return Option::fromValue($named->first())
            ->filter(fn (MessageHeader $message): bool => $this->policy->view($message->inboxId))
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
        if (! $this->policy->write($message->inboxId)) {
            $copy = MenuGroupData::items(self::CLIPBOARD_GROUP, [self::copy()]);

            return MenuData::forSubject(self::KEY, $message->id, [$copy])->withTime($message->createdAt);
        }

        $full = $this->inboxes->findMessageById($message->id);

        $groups = [
            MenuGroupData::items(self::MESSAGE_GROUP, [self::reply(), self::quote(), self::react()]),
            MenuGroupData::items(self::CLIPBOARD_GROUP, [self::copy()]),
            ...$this->pinGroupsOf($message, $full),
        ];

        if ($message->actorId === $this->current->actor()->actorId()) {
            array_push($groups, ...self::ownGroups($message, $full));
        }

        return MenuData::forSubject(self::KEY, $message->id, $groups)->withTime($message->createdAt);
    }

    /**
     * Pin at the top, with the first sentence of the message as its words; nothing for a message without words.
     *
     * @param  MessageHeader  $message
     * @param  Option<MessageContract>  $full
     * @return list<MenuGroupData>
     */
    private function pinGroupsOf(MessageHeader $message, Option $full = new None()): array
    {
        $words = $full->flatMap(self::firstSentenceOf(...));
        $destination = RecordReference::to(Message::class, $message->id)->toText();
        $groups = [];

        foreach ($words as $text) {
            $pin = ChatActionsData::pinOf($message->inboxId, $destination, $text);

            $groups[] = MenuGroupData::ofActions('pin', [$pin]);
        }

        return $groups;
    }

    /**
     * The first sentence of the message without the marks of its markdown; none for a message without words.
     *
     * @param  MessageContract  $message
     * @return Option<string>
     */
    private static function firstSentenceOf(MessageContract $message): Option
    {
        $firstBlock = Str::before(trim($message->body), "\n\n");
        $start = ChatReplyData::startOf($firstBlock, self::READ_CHARACTERS);

        return Option::fromValue(Str::match(self::FIRST_SENTENCE, $start));
    }

    /**
     * What only the writer of a message can do with it: change it, and delete it after asking.
     *
     * @param  MessageHeader  $message
     * @param  Option<MessageContract>  $full
     * @return list<MenuGroupData>
     */
    private static function ownGroups(MessageHeader $message, Option $full = new None()): array
    {
        $edit = MenuItemData::action(
            'edit',
            __('core.frontend.words.edit'),
            EditMessageMenuActionData::from(),
            Icon::Lines,
        );

        $address = ReaderActionAddress::of(DeleteMessageCommand::class, $message->inboxId, [
            'message' => $message->id,
            ...ReaderActionAddress::QUIET,
        ]);

        $delete = PageActionData::post(__('core.frontend.words.delete'), $address, ['newestEntries'])
            ->withConfirm(self::deleteQuestionOf($full))
            ->withConfirmLine(__('chat.message_menu.delete_line'))
            ->withIcon(Icon::Delete)
            ->asDangerous()
            ->removing($message->id);

        return [
            MenuGroupData::items('own', [$edit]),
            MenuGroupData::items(MenuGroupData::DELETE, [self::delete($delete)]),
        ];
    }

    /**
     * The question before the message is deleted, with its first words when it has any.
     *
     * @param  Option<MessageContract>  $message
     * @return string
     */
    private static function deleteQuestionOf(Option $message = new None()): string
    {
        return $message
            ->map(self::firstWordsOf(...))
            ->filter(static fn (string $words): bool => Str::length($words) > 0)
            ->map(self::namedDeleteQuestionOf(...))
            ->getOrElse(__('chat.message_menu.delete_question'));
    }

    /**
     * The start of the message without the marks of its markdown, at most 40 characters.
     */
    private static function firstWordsOf(MessageContract $message): string
    {
        return ChatReplyData::startOf($message->body, self::NAMED_CHARACTERS);
    }

    /**
     * The question before a message with these first words is deleted.
     */
    private static function namedDeleteQuestionOf(string $words): string
    {
        return __('chat.message_menu.delete_named_question', ['name' => $words]);
    }

    /**
     * The item that deletes the message.
     */
    private static function delete(PageActionData $page): MenuItemData
    {
        $action = DeleteMessageMenuActionData::from(['page' => $page]);

        return MenuItemData::action('delete', $page->label, $action, Icon::Delete)->asDangerous();
    }

    /**
     * The item that writes a reply to the message.
     */
    private static function reply(): MenuItemData
    {
        return MenuItemData::action(
            'reply',
            __('chat.message_menu.reply'),
            ReplyToMessageMenuActionData::from(),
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
            QuoteMessageMenuActionData::from(),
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
            CopyMessageMenuActionData::from(),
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
