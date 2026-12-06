<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ProjectChatMark;

use App\Bus\Attributes\Atomic;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\DockProjectedSource\DockProjectedSourceCommand;
use Domain\Chat\Commands\ShowProjectedTranscriptSource\ShowProjectedTranscriptSourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\SourceEntryScope;
use Domain\Chat\Support\Cards\DockIdentity;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Resolver Scopes ]----------

#[Scoped(ChatMessage::class, SourceEntryScope::class)]

#[Scoped(Chat::class, [new InboxScope('change.address.inbox.id'), new PredicateScope('notRemoving')])]

/**
 * Keeps the newer view of a mark in the chat its fact named and shows it there: a new line of its own, or the record
 * it stands for docked once and its one row refreshed after. A chat that is gone, a recipient no longer in it, or a
 * version already shown changes nothing.
 */

#[Atomic]
final readonly class ProjectChatMarkHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     * @param  ChatMessageResolver<Option<ChatMessage>>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('activeMembers')]
        private ChatResolver $chat,

        #[Optional]
        private ChatMessageResolver $message,

    ) {}

    /**
     * @return Generator<int, DockProjectedSourceCommand|ShowProjectedTranscriptSourceCommand, mixed, Option<RecordIdentity>>
     */
    public function handle(ProjectChatMarkCommand $command): Generator
    {
        $change = $command->change;
        $chat = $this->chat->resolve();

        if ($chat->isEmpty() || ! $chat->get()->hasActiveMember($change->address->recipient)) {
            return None::create();
        }

        $mark = $chat->get()->markOf($change->source)->getOrCall(static fn () => ActivityMark::createForChange($change));

        if (! $mark->show($change)) {
            return None::create();
        }

        $shown = RecordIdentity::of($mark);

        if (! $change->docksSource() && $mark->wasRecentlyCreated) {
            yield new ShowProjectedTranscriptSourceCommand($change->chatId(), $shown, ChatMessageType::Event);
        }

        if ($change->docksSource() && ! $this->refreshes($change)) {
            yield new DockProjectedSourceCommand($change->chatId(), DockIdentity::of($change->source), $change->recipient());
            yield new ShowProjectedTranscriptSourceCommand($change->chatId(), $change->source, ChatMessageType::Event);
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
