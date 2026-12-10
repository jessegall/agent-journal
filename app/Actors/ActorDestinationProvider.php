<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorSource;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Inboxes\Contracts\LabelledInbox;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Records\AssignmentDestination;
use App\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Records\Contracts\DestinationProvider;
use App\Resolvers\Inboxes\ForwardingInboxResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Assign\AssigneeIdentity;

/**
 * An actor's destinations: the forwarding inbox it is attached to when there is one, otherwise the actor itself with
 * its own inbox.
 *
 * @deprecated
 */
final readonly class ActorDestinationProvider implements DestinationProvider
{
    public function __construct(
        private AssignmentProviderRegistry $providers,
        private ActorSource $actors,
    ) {}

    public function destinationsFor(AssigneeIdentity $requested): AssignmentDestinationContract
    {
        $assignee = $this->providers->assigneeProvider($requested->type)->requireEligible($requested);
        $identity = ActorReference::fromStored($requested->type, $requested->id);
        $found = ForwardingInboxResolver::of($identity)->resolve();

        if ($found->isDefined()) {
            $forwarding = $found->get();

            return AssignmentDestination::resolved($forwarding, $forwarding);
        }

        return AssignmentDestination::direct($assignee, fn () => $this->defaultInboxOf($identity));
    }

    /**
     * The default inbox the actor names; an actor that names none has no inbox of its own.
     *
     * @throws InboxUnavailable
     */
    private function defaultInboxOf(ActorReference $identity): LabelledInbox
    {
        $actor = $this->actors->get($identity);

        if (! self::isDefaultInboxHolder($actor)) {
            throw InboxUnavailable::forActor($identity->actorId());
        }

        return InboxResolver::one($actor->defaultInboxId())->resolve();
    }

    /**
     * @phpstan-assert-if-true DefaultInboxHolder $actor
     */
    private static function isDefaultInboxHolder(Actor $actor): bool
    {
        return $actor instanceof DefaultInboxHolder;
    }
}
