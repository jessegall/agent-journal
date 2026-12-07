<?php

declare(strict_types=1);

namespace App\Records;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Contracts\LabelledInbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Resolvers\Inboxes\InboxResolver;
use Closure;

final readonly class AssignmentDestination implements AssignmentDestinationContract
{
    /**
     * @param  Closure(): LabelledInbox  $readInbox
     */
    private function __construct(private Assignee $holder, private Closure $readInbox) {}

    public static function direct(Assignee $holder, Actor $actor): self
    {
        return new self($holder, fn () => self::defaultInboxOf($actor));
    }

    public static function resolved(Assignee $holder, LabelledInbox $inbox): self
    {
        return new self($holder, fn () => $inbox);
    }

    public function assignee(): Assignee
    {
        return $this->holder;
    }

    public function inbox(): LabelledInbox
    {
        return ($this->readInbox)();
    }

    /**
     * The default inbox the actor names; an actor that names none has no inbox of its own.
     *
     * @throws InboxUnavailable
     */
    private static function defaultInboxOf(Actor $actor): LabelledInbox
    {
        if (! self::isDefaultInboxHolder($actor)) {
            throw InboxUnavailable::forActor($actor->actorId());
        }

        return InboxResolver::one($actor->defaultInboxId())->resolve();
    }

    /** @phpstan-assert-if-true DefaultInboxHolder $actor */
    private static function isDefaultInboxHolder(Actor $actor): bool
    {
        return $actor instanceof DefaultInboxHolder;
    }
}
