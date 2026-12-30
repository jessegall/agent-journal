<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Commands\RecordLinkChange\RecordLinkChangeCommand;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkedMessage;
use Domain\JournalLinks\Support\LocalMemberReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Keeps what happened to a message in a shared chat for the other journal, and notifies a host at once. That somebody
 * read it goes along with the next exchange.
 */
final readonly class RecordLinkChange implements RecoverableJob, ShouldQueue
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  LinkChangeType  $type
     * @param  Option<string>  $actorId  who reacted to it or read it; none for a change of the message itself
     * @param  Option<Reaction>  $reaction
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public LinkChangeType $type,
        public Option $actorId = new None(),
        public Option $reaction = new None(),
    ) {}

    /**
     * Keeps the change when the chat is shared and someone of this journal made it.
     */
    public function handle(
        CommandBus $commands,
        InboxesApi $inboxes,
        LocalMemberReader $members,
        Dispatcher $jobs,
    ): void {
        foreach (JournalLink::query()->notEnded()->forInbox($this->inboxId)->option() as $link) {
            $change = match ($this->type) {
                LinkChangeType::Written => $this->wordsOf($inboxes, $members),
                LinkChangeType::Deleted => $this->deletionIn($link),
                LinkChangeType::ReactionAdded, LinkChangeType::ReactionRemoved => $this->reactionIn($link, $members),
                LinkChangeType::Read => $this->readingIn($link, $members),
                LinkChangeType::Ended => new None(),
            };

            foreach ($change as $new) {
                $commands->dispatch(new RecordLinkChangeCommand($link->id, $new));

                if ($link->role->is(JournalLinkRole::Guest) && $this->type->isNot(LinkChangeType::Read)) {
                    $jobs->dispatch(new ExchangeWithHost($link->id));
                }
            }
        }
    }

    /**
     * That the message is gone; none for one the other journal never got, or wrote itself.
     *
     * @param  JournalLink  $link
     * @return Option<NewLinkChange>
     */
    private function deletionIn(JournalLink $link): Option
    {
        $isLocal = $link->linkedMessages()->forMessage($this->messageId)->writtenHere()->exists();

        return Option::when($isLocal, fn (): NewLinkChange => new NewLinkChange($this->type, $this->messageId, 1));
    }

    /**
     * That somebody here reacted to the message, or took it back; none for one the other journal never got.
     *
     * @param  JournalLink  $link
     * @param  LocalMemberReader  $members
     * @return Option<NewLinkChange>
     */
    private function reactionIn(JournalLink $link, LocalMemberReader $members): Option
    {
        $isShared = $link->linkedMessages()->forMessage($this->messageId)->exists();

        return $this->localActor($members)
            ->filter(static fn (): bool => $isShared)
            ->map(fn (): NewLinkChange => $this->mark(1));
    }

    /**
     * That somebody here read a message of the other journal, with the version of its words that stands here.
     *
     * @param  JournalLink  $link
     * @param  LocalMemberReader  $members
     * @return Option<NewLinkChange>
     */
    private function readingIn(JournalLink $link, LocalMemberReader $members): Option
    {
        $remoteMessage = $link->linkedMessages()->forMessage($this->messageId)->writtenThere()->option();

        return $this->localActor($members)
            ->flatMap(static fn (): Option => $remoteMessage)
            ->map(fn (LinkedMessage $message): NewLinkChange => $this->mark($message->revision));
    }

    /**
     * What the actor did with the message, a reaction or that they read it, in the version of its words.
     */
    private function mark(int $revision): NewLinkChange
    {
        return new NewLinkChange($this->type, $this->messageId, $revision, $this->actorId, $this->reaction);
    }

    /**
     * Who made the change, when they are a user or an agent of this journal.
     *
     * @param  LocalMemberReader  $members
     * @return Option<string>
     */
    private function localActor(LocalMemberReader $members): Option
    {
        return $this->actorId->filter(static fn (string $actorId): bool => $members->among([$actorId]) !== []);
    }

    /**
     * The words the message has now; none when it is gone, or when no user or agent of this journal wrote it.
     *
     * @param  InboxesApi  $inboxes
     * @param  LocalMemberReader  $members
     * @return Option<NewLinkChange>
     */
    private function wordsOf(InboxesApi $inboxes, LocalMemberReader $members): Option
    {
        return $inboxes->findMessageById($this->messageId)
            ->filter(static fn (MessageContract $message): bool => $members->among([$message->actorId]) !== [])
            ->map(fn (MessageContract $message): int => max(1, $message->version))
            ->map(fn (int $revision): NewLinkChange => new NewLinkChange($this->type, $this->messageId, $revision));
    }
}
