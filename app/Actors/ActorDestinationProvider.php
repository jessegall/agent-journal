<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorInboxQuery;
use App\Actors\Contracts\ActorRepository;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Inboxes\Models\Inbox;
use App\Records\AssignmentDestination;
use App\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Records\Contracts\DestinationProvider;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Resolver\Attributes\Resolver;

/**
 * An actor's destinations: the forwarding inbox it is attached to when there is one, otherwise the actor itself with
 * its own inbox.
 */
final readonly class ActorDestinationProvider implements DestinationProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private AssignmentProviderRegistry $providers,
        private ActorRepository $actors,
        private ActorInboxQuery $inboxes,

    ) {}

    public function destinationsFor(AssigneeIdentity $requested): AssignmentDestinationContract
    {
        $assignee = $this->providers->assigneeProvider($requested->type)->requireEligible($requested);
        $identity = ActorReference::fromStored($requested->type, $requested->id);
        $found = $this->inbox->oldestForwardingFor($identity)->optional()->resolve();

        if ($found->isDefined()) {
            $forwarding = $found->get();

            return AssignmentDestination::resolved($forwarding, $forwarding);
        }

        return AssignmentDestination::direct($assignee, $this->actors->get($identity), $this->inboxes);
    }
}
