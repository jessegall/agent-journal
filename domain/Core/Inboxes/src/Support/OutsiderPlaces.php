<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;

/**
 * Where someone of another journal may be: in the inbox that journal shares, and in no other. Nobody there would ever
 * read what is written anywhere else.
 */
#[Scoped]
final readonly class OutsiderPlaces
{
    public function __construct(private ActorOriginReader $origins) {}

    /**
     * Whether the actor comes from another journal.
     */
    public function isOutsider(string $actorId): bool
    {
        return $this->originOf($actorId)->isDefined();
    }

    /**
     * The id of the inbox an actor of another journal is reached in; refused when that inbox is gone, and none for an
     * actor of this journal.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function inboxIdOf(Actor $actor): Option
    {
        foreach ($this->originOf($actor->actorId()) as $origin) {
            $inbox = $origin->place->filter(static fn (RecordReference $place): bool => $place->isOf(Inbox::class));

            return new Some($inbox->getOrThrow(InboxRefused::outsiderElsewhere($actor->name()))->id);
        }

        return new None();
    }

    /**
     * Refuses an actor of another journal in any inbox but its own.
     */
    public function assertMayEnter(Inbox $inbox, Actor $actor): void
    {
        foreach ($this->inboxIdOf($actor) as $inboxId) {
            if ($inboxId !== $inbox->id) {
                throw InboxRefused::outsiderElsewhere($actor->name());
            }
        }
    }

    /**
     * Refuses actors of another journal in an inbox that is new, as none of them has its place there.
     *
     * @param  list<Actor>  $actors
     */
    public function assertNoneOf(array $actors): void
    {
        foreach ($actors as $actor) {
            if ($this->isOutsider($actor->actorId())) {
                throw InboxRefused::outsiderElsewhere($actor->name());
            }
        }
    }

    /**
     * Where the actor comes from; none for one of this journal.
     *
     * @param  string  $actorId
     * @return Option<ActorOrigin>
     */
    private function originOf(string $actorId): Option
    {
        return Option::fromArraysValue($this->origins->originsOf([$actorId]), $actorId);
    }
}
