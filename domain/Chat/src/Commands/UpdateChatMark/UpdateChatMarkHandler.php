<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateChatMark;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\ContinuesGracefully;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DockActivitySource\DockActivitySourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Contracts\ActiveChatHandler;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Domain\Chat\Support\Cards\DockIdentity;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope(new Bind('change.address.recipient')))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Keeps the newer view of a mark in the chat its fact named and shows it there: a new line of its own, or the record
 * it stands for docked once and its one row refreshed after. A chat that is gone, a recipient no longer in it, or a
 * version already shown changes nothing.
 */
final readonly class UpdateChatMarkHandler extends ChatCommandHandler implements ActiveChatHandler, ContinuesGracefully
{
    /**
     * @param  ChatResolver<Chat>  $chat
     * @param  ChatResolver<Option<Chat>>  $holder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ChatResolver $chat,

        #[Optional, Scoped(ChatResolver::SHOWING_SOURCE, 'change.source', reset: true)]
        private ChatResolver $holder,

    ) {}

    /**
     * @return Generator<int, DockActivitySourceCommand|CreateChatMessageCommand, mixed, Option<RecordIdentity>>
     */
    public function handle(UpdateChatMarkCommand $command): Generator
    {
        $change = $command->change;

        $shownMark = $this->shownMark($change);

        if ($shownMark->isEmpty()) {
            return None::create();
        }

        $mark = $shownMark->get();

        if ($this->hasNewUndockedMark($change, $mark)) {
            yield CreateChatMessageCommand::of($change->chatId(), $mark, ChatMessageType::Event);
        }

        if ($this->needsNewDockEntry($change)) {
            yield new DockActivitySourceCommand($change->chatId(), DockIdentity::of($change->source), $change->recipient());
            yield new CreateChatMessageCommand(
                $change->chatId(),
                $change->source,
                $change->origin->actor,
                ChatMessageType::Event,
            );
        }

        return Some::create(RecordIdentity::of($mark));
    }

    /**
     * Whether the record already has its row: a row in this chat is refreshed in place, and a row that shows the
     * record in another chat is left where it is.
     */
    private function refreshes(MarkChange $change): bool
    {
        $holder = $this->holder->resolve();
        $entry = $holder->flatMap(static fn (Chat $chat) => $chat->entryOfSource($change->source));

        if ($this->hasEntryInChat($entry, $change)) {
            $entry->get()->reload();
        }

        return $entry->isDefined();
    }

    /**
     * The chat's mark of the change's source, showing the change: made when the source has none yet, none when its mark
     * already shows a newer change.
     *
     * @return Option<ActivityMark>
     */
    private function shownMark(MarkChange $change): Option
    {
        $chat = $this->chat->resolve();
        $existing = $chat->markOf($change->source);

        if ($existing->isEmpty()) {
            return Some::create($chat->createActivityMarkForChange($change));
        }

        $mark = $existing->get();

        if ($mark->show($change)) {
            return Some::create($mark);
        }

        return None::create();
    }

    private function hasNewUndockedMark(
        MarkChange $change,
        ActivityMark $mark,
    ): bool {
        return ! $change->docksSource() && $mark->wasRecentlyCreated;
    }

    private function needsNewDockEntry(MarkChange $change): bool
    {
        return $change->docksSource() && ! $this->refreshes($change);
    }

    /** @param  \PhpOption\Option<*>  $entry */
    private function hasEntryInChat(Option $entry, MarkChange $change): bool
    {
        return $entry->isDefined() && $entry->get()->inbox_id === $change->chatId();
    }
}
