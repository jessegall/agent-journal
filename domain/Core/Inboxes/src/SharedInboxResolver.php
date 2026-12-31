<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Commands\OpenDirectInbox\OpenDirectInboxCommand;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\AgentMessageGate;
use Domain\Core\Inboxes\Support\OutsiderPlaces;

/**
 * The inbox a message goes to when its writer names an inbox or only who gets it, such as agent:17.
 */
final readonly class SharedInboxResolver
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private ActorResolver $actors,
        private RecordTypeRegistry $types,
        private OutsiderPlaces $places,
        private WorkerAccess $workers,
        private AgentMessageGate $gate,
    ) {}

    /**
     * The id of the named inbox, or of the newest one the acting actor has with the named recipient alone, made when
     * they have none; refused for the actor itself, or when a guard refuses the inbox.
     *
     * @param  string|Actor  $recipient
     * @param  bool  $isAnswered  whether the writer reads a refusal as the answer of its call
     * @param  Option<string>  $body  the words the inbox is asked for, which a refusal keeps
     * @return string
     */
    public function inboxIdOf(string|Actor $recipient, bool $isAnswered = false, Option $body = new None()): string
    {
        if (is_string($recipient)) {
            return $this->inboxIdNamed($recipient, $isAnswered, $body);
        }

        $sender = $this->current->actor();

        $this->assertRecipient($sender, $recipient->actorId(), $recipient->actorId());

        return $this->inboxIdBetween($sender, $recipient, $isAnswered, $body);
    }

    /**
     * The inbox of the address, which can name an inbox directly or the actor who gets the message.
     *
     * @param  string  $recipient
     * @param  bool  $isAnswered
     * @param  Option<string>  $body
     * @return string
     */
    private function inboxIdNamed(string $recipient, bool $isAnswered, Option $body = new None()): string
    {
        $reference = RecordReference::findInText($recipient);

        foreach ($reference->filter(
            static fn (RecordReference $record): bool => $record->isOf(Inbox::class),
        ) as $inbox) {
            if ($inbox->toText() === $recipient) {
                return $inbox->id;
            }
        }

        $inboxId = $this->types->idOf(Inbox::class, $recipient);

        if (Inbox::findById($inboxId)->isDefined()) {
            return $inboxId;
        }

        $actor = $this->current->actor();
        $recipientId = $this->types->actorIdOf($recipient);

        $this->assertRecipient($actor, $recipientId, $recipient);

        $other = $this->actors->actorOf($recipientId);

        return $this->inboxIdBetween($actor, $other, $isAnswered, $body);
    }

    /**
     * The id of the newest inbox the two actors have alone, made when they have none; for someone of another
     * journal the one shared with it, refused for who is not in it.
     *
     * @param  Actor  $actor
     * @param  Actor  $other
     * @param  bool  $isAnswered
     * @param  Option<string>  $body
     * @return string
     */
    private function inboxIdBetween(Actor $actor, Actor $other, bool $isAnswered, Option $body = new None()): string
    {
        foreach ($this->places->inboxIdOf($other) as $inboxId) {
            return $this->sharedWith($actor, $other, $inboxId);
        }

        return Inbox::query()->onlyBetween($actor, $other)->notArchived()->newestFirst()->option()
            ->map(static fn (Inbox $shared): string => $shared->id)
            ->getOrCall(fn (): string => $this->open($actor, $other, $isAnswered, $body));
    }

    /**
     * The id of a new inbox of the two, unless a guard refuses it.
     *
     * @param  Actor  $actor
     * @param  Actor  $other
     * @param  bool  $isAnswered
     * @param  Option<string>  $body
     * @return string
     */
    private function open(Actor $actor, Actor $other, bool $isAnswered, Option $body = new None()): string
    {
        $memberIds = [$actor->actorId(), $other->actorId()];

        $this->gate->assertMayOpen($actor->actorId(), $memberIds, $isAnswered, $body);

        return $this->commands->dispatch(new OpenDirectInboxCommand($memberIds))->id;
    }

    /**
     * The id of the inbox shared with another journal, when the actor is in it.
     */
    private function sharedWith(Actor $actor, Actor $outsider, string $inboxId): string
    {
        return Inbox::query()->withMember($actor)->whereKey($inboxId)->option()
            ->map(static fn (Inbox $shared): string => $shared->id)
            ->getOrThrow(InboxRefused::outsiderElsewhere($outsider->name()));
    }

    /**
     * Refuses sending to oneself, or to an agent of another user the sender shares no inbox with.
     */
    private function assertRecipient(Actor $sender, string $recipientId, string $address): void
    {
        if ($recipientId === $sender->actorId()) {
            throw InboxRefused::messageToOneself();
        }

        if (! $this->sharesInbox($sender, $recipientId) && ! $this->workers->isOpenTo($sender, $recipientId)) {
            throw InboxRefused::recipientUnavailable($address);
        }
    }

    /**
     * Whether the two are in one inbox that is not archived, as an agent is with the one that started it.
     */
    private function sharesInbox(Actor $sender, string $recipientId): bool
    {
        return Inbox::query()
            ->withMember($sender)
            ->withAnyMember([$recipientId])
            ->notArchived()
            ->exists();
    }
}
