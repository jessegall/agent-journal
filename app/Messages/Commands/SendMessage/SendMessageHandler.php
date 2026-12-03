<?php

declare(strict_types=1);

namespace App\Messages\Commands\SendMessage;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Messages\Commands\PrepareRecipientReading\PrepareRecipientReadingCommand;
use App\Messages\Contracts\MessageSender;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipants;
use App\Messages\Models\Message;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Exceptions\CrossProjectEdge;
use Generator;

/**
 * Sends the message as the actor in hand, who must be attached to the inbox unless it is the journal itself; a target
 * must be a message of the same inbox, and an agent writes only to its own project's agents' personal inboxes. Every
 * other agent attached to the inbox is readied to read it in the same transaction.
 */
#[AtomicChildren('Reading work belongs to the message transaction.')]
final readonly class SendMessageHandler implements CommandHandler
{
    public function __construct(
        private MessageParticipants $participants,
        private ProjectJoinValidatorContract $edges,
    ) {}

    /**
     * @return Generator<int, PrepareRecipientReadingCommand, null, string>
     *
     * @throws InboxUnavailable
     * @throws CrossProjectEdge when an agent writes to the personal inbox of an agent of another project
     */
    public function handle(SendMessageCommand $command): Generator
    {
        $sender = $command->dispatchedBy();
        $inbox = $this->inboxFor($command->inboxId, $sender);

        $target = $this->target($command, $inbox);

        $number = $inbox->takeMessageNumber();

        $messageId = Message::create($inbox, $number, $sender, $command->body, $target, $command->purpose)->getKey();

        if (! $command->purpose->wakesReaders()) {
            return $messageId;
        }

        foreach (InboxMember::resolveAttachedTo([$inbox->id], Agent::class) as $agent) {
            if (! $sender->isSameAs($agent)) {
                yield new PrepareRecipientReadingCommand($agent, $inbox->id, $messageId);
            }
        }

        return $messageId;
    }

    private function inboxFor(string $inboxId, ActorReference $actor): Inbox
    {
        $isJournal = $actor->isSameAs(ActorReference::system());

        if (! $isJournal && ! InboxMember::isAttached($inboxId, $actor)) {
            throw InboxUnavailable::forActor($inboxId);
        }

        $inbox = Inbox::findLockedById($inboxId);

        if (! $isJournal) {
            $this->assertSameProjectAsOwner($this->participants->sender($actor), $inbox);
        }

        return $inbox;
    }

    /**
     * An agent writes only to the personal inbox of an agent of its own project; a user or a shared inbox is not
     * checked.
     *
     * @throws CrossProjectEdge
     */
    private function assertSameProjectAsOwner(MessageSender $sender, Inbox $inbox): void
    {
        $owner = $inbox->personal_actor->filter(fn (ActorReference $actor) => $actor->isAgent());

        if (! $sender instanceof Agent || $owner->isEmpty()) {
            return;
        }

        $ownerAgent = Agent::query()->findOrFail($owner->get()->id);
        $this->edges->assertJoinable($ownerAgent, $sender);
    }

    private function target(SendMessageCommand $command, Inbox $inbox): Message|null
    {
        if ($command->targetMessageNumber === null) {
            return null;
        }

        return Message::query()->inInbox($inbox->id)->withNumber($command->targetMessageNumber)->firstOrFail();
    }
}
