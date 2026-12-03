<?php

declare(strict_types=1);

namespace App\Actors;

use App\Actors\Contracts\ActorInboxQuery;
use App\Actors\Contracts\ActorRepository;
use App\Assignments\Contracts\AssignmentProviders;
use App\Inboxes\Models\Inbox;
use App\Records\Contracts\DestinationProvider;
use App\Records\Contracts\Destinations as DestinationsContract;
use App\Records\Destinations;
use App\Support\Assign\AssigneeIdentity;

/**
 * An actor's destinations: the forwarding inbox it is attached to when there is one, otherwise the actor itself with
 * its own inbox.
 */
final readonly class ActorDestinationProvider implements DestinationProvider
{
    public function __construct(
        private AssignmentProviders $providers,
        private ActorRepository $actors,
        private ActorInboxQuery $inboxes,
    ) {}

    public function destinationsFor(AssigneeIdentity $requested): DestinationsContract
    {
        $assignee = $this->providers->assigneeProvider($requested->type)->requireEligible($requested);
        $identity = ActorReference::fromStored($requested->type, $requested->id);
        $forwarding = Inbox::query()->forwarding()->attachedTo($identity)->oldestFirst()->first();

        if ($forwarding !== null) {
            return Destinations::resolved($forwarding, $forwarding);
        }

        return Destinations::direct($assignee, $this->actors->get($identity), $this->inboxes);
    }
}
