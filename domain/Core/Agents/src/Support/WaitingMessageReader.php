<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Ids;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which messages of an inbox still wait for an agent.
 */
#[Scoped]
final readonly class WaitingMessageReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private ActorOriginReader $origins,
    ) {}

    /**
     * Whether the message of the reply still waits for the agent.
     */
    public function isWaiting(ReplyToMessage $reply): bool
    {
        $actor = $this->actors->actorOf($reply->actorId);
        $filters = MessageFilters::inInbox($reply->inboxId)->only($reply->messageId)->unreadBy($actor);

        if (! $this->inboxes->messageExists($filters) && ! $this->isStillOwed($reply, $actor)) {
            return false;
        }

        return TurnDelivery::query()
            ->forActorId($reply->actorId)
            ->inInbox($reply->inboxId)
            ->sending()
            ->containingAny([$reply->messageId])
            ->doesntExist();
    }

    /**
     * The messages that wait for the agent in the inbox and may be handed over, the oldest first.
     *
     * @param  ReplyToMessage  $reply
     * @return list<string>
     */
    public function idsFor(ReplyToMessage $reply): array
    {
        $actor = $this->actors->actorOf($reply->actorId);
        $waitingIds = $this->unreadIdsIn($reply->inboxId, $reply->actorId);

        if ($this->isStillOwed($reply, $actor)) {
            $waitingIds = array_values(array_unique([$reply->messageId, ...$waitingIds]));
        }

        return $this->sameWritersAs($reply, self::deliverableIdsOf($reply, $waitingIds));
    }

    /**
     * Whether the inbox holds a message the agent has not read.
     */
    public function isAnyUnreadIn(string $inboxId, string $actorId): bool
    {
        $filters = MessageFilters::inInbox($inboxId)->unreadBy($this->actors->actorOf($actorId));

        return $this->inboxes->messageExists($filters);
    }

    /**
     * The messages of the inbox the agent has not read.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<string>
     */
    public function unreadIdsIn(string $inboxId, string $actorId): array
    {
        $filters = MessageFilters::inInbox($inboxId)->unreadBy($this->actors->actorOf($actorId));

        return $this->inboxes->findMessages($filters, new Ids());
    }

    /**
     * The messages that may go in one turn with the one of the reply: those of writers from outside, or those from here.
     *
     * @param  ReplyToMessage  $reply
     * @param  list<string>  $waitingIds
     * @return list<string>
     */
    private function sameWritersAs(ReplyToMessage $reply, array $waitingIds): array
    {
        // One message alone, the reply's own, goes with no other.
        if (array_diff($waitingIds, [$reply->messageId]) === []) {
            return $waitingIds;
        }

        $filters = MessageFilters::inInbox($reply->inboxId)->only([$reply->messageId, ...$waitingIds]);
        $messages = $this->inboxes->findMessages($filters, new MessageHeaders());
        $writerIds = $messages->pluck('actorId', 'id')->all();
        $origins = $this->origins->originsOf(array_values(array_unique($writerIds)));

        if ($origins === [] || ! array_key_exists($reply->messageId, $writerIds)) {
            return $waitingIds;
        }

        $outsideIds = array_keys(array_intersect($writerIds, array_keys($origins)));

        if (in_array($reply->messageId, $outsideIds, true)) {
            return array_values(array_intersect($waitingIds, $outsideIds));
        }

        return array_values(array_diff($waitingIds, $outsideIds));
    }

    /**
     * Whether the agent read the message and wrote no answer to it since; not for one that was deleted.
     */
    private function isStillOwed(ReplyToMessage $reply, Actor $actor): bool
    {
        $filters = MessageFilters::inInbox($reply->inboxId);

        return $reply->isOwed
            && $this->inboxes->messageExists($filters->only($reply->messageId))
            && ! $this->inboxes->messageExists($filters->answering($reply->messageId)->writtenBy($actor));
    }

    /**
     * The waiting messages a turn may hand over: none that an earlier turn left being handed over, as the driver may
     * have taken them already.
     *
     * @param  ReplyToMessage  $reply
     * @param  list<string>  $waitingIds
     * @return list<string>
     */
    private static function deliverableIdsOf(ReplyToMessage $reply, array $waitingIds): array
    {
        $uncertain = TurnDelivery::query()
            ->forActorId($reply->actorId)
            ->inInbox($reply->inboxId)
            ->sending()
            ->containingAny($waitingIds)
            ->pluck('message_ids')
            ->flatten()
            ->all();

        return array_values(array_diff($waitingIds, $uncertain));
    }
}
