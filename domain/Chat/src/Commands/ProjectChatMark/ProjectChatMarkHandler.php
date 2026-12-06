<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ProjectChatMark;

use App\Bus\Attributes\Atomic;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DockProjectedSource\DockProjectedSourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Commands\Support\RequiresActiveChat;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Cards\DockIdentity;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Resolver Scopes ]----------

#[Scoped(Chat::class, new PredicateScope('attachedTo', new Bind('change.address.recipient')))]

#[Scoped(ChatMessage::class, new PredicateScope('forSourceKey', new Bind('source.type'), new Bind('source.id')))]

/**
 * Keeps the newer view of a mark in the chat its fact named and shows it there: a new line of its own, or the record
 * it stands for docked once and its one row refreshed after. A chat that is gone, a recipient no longer in it, or a
 * version already shown changes nothing.
 */

#[Atomic]
final readonly class ProjectChatMarkHandler extends ChatCommandHandler implements RequiresActiveChat
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     * @param  ChatMessageResolver<Option<ChatMessage>>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ChatResolver $chat,

        #[Optional]
        private ChatMessageResolver $message,

    ) {}

    /**
     * @return Generator<int, DockProjectedSourceCommand|CreateChatMessageCommand, mixed, Option<RecordIdentity>>
     */
    public function handle(ProjectChatMarkCommand $command): Generator
    {
        $change = $command->change;
        $chat = $this->chat->resolve();

        if ($chat->isEmpty()) {
            return None::create();
        }

        $mark = $chat->get()->markOf($change->source)->getOrCall(static fn () => ActivityMark::createForChange($change));

        if (! $mark->show($change)) {
            return None::create();
        }

        $shown = RecordIdentity::of($mark);

        if (! $change->docksSource() && $mark->wasRecentlyCreated) {
            yield CreateChatMessageCommand::of($change->chatId(), $mark, ChatMessageType::Event);
        }

        if ($change->docksSource() && ! $this->refreshes($change)) {
            yield new DockProjectedSourceCommand(
                $change->chatId(),
                DockIdentity::of($change->source),
                $change->recipient(),
                $change->projectKey,
            );
            yield new CreateChatMessageCommand(
                $change->chatId(),
                $change->source,
                $change->origin->actor,
                ChatMessageType::Event,
            );
        }

        return Some::create($shown);
    }

    /**
     * Whether the record already has its row: a row in this chat is refreshed in place, and a row that shows the
     * record in another chat is left where it is.
     */
    private function refreshes(MarkChange $change): bool
    {
        $entry = $this->message->resolve();

        if ($entry->isDefined() && $entry->get()->inbox_id === $change->chatId()) {
            $entry->get()->reload();
        }

        return $entry->isDefined();
    }
}
