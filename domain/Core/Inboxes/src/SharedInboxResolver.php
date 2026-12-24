<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Domain\Core\Inboxes\Commands\OpenDirectInbox\OpenDirectInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Inbox;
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
        private ActorNameReader $names,
        private RecordTypeRegistry $types,
        private OutsiderPlaces $places,
        private WorkerAccess $workers,
    ) {}

    /**
     * The id of the named inbox, or of the newest one the acting actor has with the named recipient alone, made when
     * they have none; refused for the actor itself.
     */
    public function inboxIdOf(string $recipient): string
    {
        $inboxId = $this->types->idOf(Inbox::class, $recipient);

        if (Inbox::query()->whereKey($inboxId)->exists()) {
            return $inboxId;
        }

        $actor = $this->current->actor();
        $other = $this->recipientOf($recipient, $actor);

        return $this->inboxIdBetween($actor, $other);
    }

    /**
     * The id of the newest inbox the two actors have alone, made when they have none; for someone of another
     * journal the one shared with it, refused for who is not in it.
     */
    public function inboxIdBetween(Actor $actor, Actor $other): string
    {
        foreach ($this->places->inboxIdOf($other) as $inboxId) {
            return $this->sharedWith($actor, $other, $inboxId);
        }

        return Inbox::query()->onlyBetween($actor, $other)->notArchived()->newestFirst()->option()
            ->map(static fn (Inbox $shared): string => $shared->id)
            ->getOrCall(fn (): string => $this->createBetween($actor, $other));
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
     * The actor the recipient names; refused when that is the sender, or an agent of another user.
     */
    private function recipientOf(string $recipient, Actor $sender): Actor
    {
        $recipientId = $this->types->actorIdOf($recipient);

        if ($recipientId === $sender->actorId()) {
            throw InboxRefused::messageToOneself();
        }

        $this->workers->assertOpenTo($sender, $recipientId);

        return $this->actors->actorOf($recipientId);
    }

    /**
     * Makes an inbox for the two actors, named after them.
     */
    private function createBetween(Actor $actor, Actor $other): string
    {
        $memberIds = [$actor->actorId(), $other->actorId()];

        $label = __('inboxes.shared_inbox_resolver.label', [
            'actor' => $this->names->nameOf($actor->actorId()),
            'other' => $this->names->nameOf($other->actorId()),
        ]);

        return $this->commands->dispatch(new OpenDirectInboxCommand(CreateInboxData::new($label), $memberIds))->id;
    }
}
