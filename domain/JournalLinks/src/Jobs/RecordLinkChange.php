<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Commands\RecordLinkChange\RecordLinkChangeCommand;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkedMessage;
use Domain\JournalLinks\Support\LocalMembers;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Keeps what happened to a message in a shared chat for the other journal, and tells a host at once. That somebody read it
 * goes along with the next exchange.
 */
final readonly class RecordLinkChange implements RecoverableJob, ShouldQueue
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  LinkChangeKind  $kind
     * @param  Option<string>  $actorId  who reacted to it or read it; none for a change of the message itself
     * @param  Option<Reaction>  $reaction
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public LinkChangeKind $kind,
        public Option $actorId = new None(),
        public Option $reaction = new None(),
    ) {}

    /**
     * Keeps the change when the chat is shared and someone of this journal made it.
     */
    public function handle(CommandBus $commands, InboxesApi $inboxes, LocalMembers $members, Dispatcher $jobs): void
    {
        foreach (JournalLink::query()->notEnded()->forInbox($this->inboxId)->option() as $link) {
            $change = match ($this->kind) {
                LinkChangeKind::Written => $this->wordsOf($inboxes, $members),
                LinkChangeKind::Deleted => $this->deletionIn($link),
                LinkChangeKind::ReactionAdded, LinkChangeKind::ReactionRemoved => $this->reactionIn($link, $members),
                LinkChangeKind::Read => $this->readingIn($link, $members),
                LinkChangeKind::Ended => new None(),
            };

            foreach ($change as $new) {
                $commands->dispatch(new RecordLinkChangeCommand($link->id, $new));

                if ($link->role->is(JournalLinkRole::Guest) && $this->kind->isNot(LinkChangeKind::Read)) {
                    $jobs->dispatch(new ExchangeWithHost($link->id));
                }
            }
        }
    }

    /**
     * That the message is gone; none for one the other journal never heard of, or wrote itself.
     *
     * @param  JournalLink  $link
     * @return Option<NewLinkChange>
     */
    private function deletionIn(JournalLink $link): Option
    {
        $isOurs = $link->linkedMessages()->forMessage($this->messageId)->where('is_ours', true)->exists();

        return Option::when($isOurs, fn (): NewLinkChange => new NewLinkChange($this->kind, $this->messageId, 1));
    }

    /**
     * That somebody here reacted to the message, or took it back; none for one the other journal never heard of.
     *
     * @param  JournalLink  $link
     * @param  LocalMembers  $members
     * @return Option<NewLinkChange>
     */
    private function reactionIn(JournalLink $link, LocalMembers $members): Option
    {
        $isShared = $link->linkedMessages()->forMessage($this->messageId)->exists();

        return $this->localActor($members)
            ->filter(static fn (): bool => $isShared)
            ->map(fn (): NewLinkChange => new NewLinkChange(
                $this->kind,
                $this->messageId,
                1,
                $this->actorId,
                $this->reaction,
            ));
    }

    /**
     * That somebody here read a message of the other journal, with the version of its words that stands here.
     *
     * @param  JournalLink  $link
     * @param  LocalMembers  $members
     * @return Option<NewLinkChange>
     */
    private function readingIn(JournalLink $link, LocalMembers $members): Option
    {
        return $this->localActor($members)
            ->flatMap(fn (): Option => $link->linkedMessages()
                ->forMessage($this->messageId)
                ->where('is_ours', false)
                ->option())
            ->map(fn (LinkedMessage $theirs): NewLinkChange => new NewLinkChange(
                $this->kind,
                $this->messageId,
                $theirs->revision,
                $this->actorId,
            ));
    }

    /**
     * Who made the change, when they are a user or an agent of this journal.
     *
     * @param  LocalMembers  $members
     * @return Option<string>
     */
    private function localActor(LocalMembers $members): Option
    {
        return $this->actorId->filter(static fn (string $actorId): bool => $members->tell([$actorId]) !== []);
    }

    /**
     * The words the message has now; none when it is gone, or when no user or agent of this journal wrote it.
     *
     * @param  InboxesApi  $inboxes
     * @param  LocalMembers  $members
     * @return Option<NewLinkChange>
     */
    private function wordsOf(InboxesApi $inboxes, LocalMembers $members): Option
    {
        return $inboxes->findMessageById($this->messageId)
            ->filter(static fn (MessageContract $message): bool => $members->tell([$message->actorId]) !== [])
            ->flatMap(fn (MessageContract $message): Option => new Some(
                new NewLinkChange($this->kind, $message->id, max(1, $message->version)),
            ));
    }
}
