<?php

declare(strict_types=1);

namespace App\Deprecated\Actors;

use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\ActorSource;
use App\Deprecated\Actors\Contracts\DefaultInboxHolder;
use App\Deprecated\Assignments\Contracts\AssignmentProviderRegistry;
use App\Inboxes\Contracts\LabelledInbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Deprecated\Records\AssignmentDestination;
use App\Deprecated\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Deprecated\Records\Contracts\DestinationProvider;
use App\Deprecated\Resolvers\Inboxes\ForwardingInboxResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Actors\ActorReference;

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
