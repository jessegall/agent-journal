<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ProjectChatMark;

use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Commands\DockProjectedSource\DockProjectedSourceCommand;
use Domain\Chat\Commands\ShowProjectedTranscriptSource\ShowProjectedTranscriptSourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Resolvers\ActivityMarkResolver;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Chat\Support\Cards\DockIdentity;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[AtomicChildren('A mark and the chat line that shows it commit together.')]
final readonly class ProjectChatMarkHandler extends ChatCommandHandler
{
    /**
     * @param  ActivityMarkResolver<ActivityMark>  $mark
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ActivityMarkResolver $mark,

        #[Resolver]
        private ChatMessageResolver $message,

        #[Resolver]
        private InboxMemberResolver $member,

        #[Locked]
        private InboxResolver $inbox,

    ) {}

    /**
     * Keeps the newer view of the mark in the chat its fact named and shows it there: a new line of its own, or the
     * record it stands for docked once and its one row refreshed after; a chat that is gone, a recipient no longer in
     * it, or a version already shown changes nothing. Answers the mark it changed.
     *
     * @return Generator<int, DockProjectedSourceCommand|ShowProjectedTranscriptSourceCommand, mixed, Option<RecordIdentity>>
     */
    public function handle(ProjectChatMarkCommand $command): Generator
    {
        $change = $command->change;

        if (! $this->admits($change)) {
            return None::create();
        }

        $existing = $this->mark->forChangedSource($change)->optional()->resolve();
        $mark = $existing->getOrCall(static fn () => ActivityMark::createForChange($change));

        if (! $mark->show($change)) {
            return None::create();
        }

        $shown = RecordIdentity::of($mark);

        if ($change->docksSource()) {
            yield from $this->locationCard($change);
        } elseif ($mark->wasRecentlyCreated) {
            yield new ShowProjectedTranscriptSourceCommand($change->chatId(), $shown, ChatMessageType::Event);
        }

        return Some::create($shown);
    }

    /**
     * The record docks in the chat with its row on the first change; a later one refreshes that row in place. A row
     * that shows the record in another chat is left where it is.
     *
     * @return Generator<int, DockProjectedSourceCommand|ShowProjectedTranscriptSourceCommand, mixed, void>
     */
    private function locationCard(MarkChange $change): Generator
    {
        $chatId = $change->chatId();
        $found = $this->message->forSourceKey($change->source->type, $change->source->id)->optional()->resolve();

        if ($found->isEmpty()) {
            $source = DockIdentity::of($change->source);

            yield new DockProjectedSourceCommand($chatId, $source, $change->recipient());

            yield new ShowProjectedTranscriptSourceCommand($chatId, $change->source, ChatMessageType::Event);

            return;
        }

        $entry = $found->get();

        if ($entry->inbox_id === $chatId) {
            $entry->reload();
        }
    }

    /**
     * Whether the chat the fact named still stands, locked for this write, with its recipient still in it.
     */
    private function admits(MarkChange $change): bool
    {
        $address = $change->address;

        if ($address->inbox->type !== Inbox::linkType()) {
            return false;
        }

        $chat = $this->inbox->notRemovingWithId($address->inbox->id)->optional()->resolve();

        if ($chat->isEmpty()) {
            return false;
        }

        return $this->member->isAttached($chat->get()->id, $address->recipient)->resolve();
    }
}
