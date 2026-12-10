<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorTypeRegistry;
use App\Assignments\Contracts\SharedHolderQuery as SharedHoldersContract;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Support\Assign\AssigneeIdentity;

/**
 * An actor shares the work of every inbox it is attached to.
 *
 * @deprecated
 */
final readonly class InboxSharedHolderSource implements SharedHoldersContract
{
    public function __construct(private ActorTypeRegistry $actorTypes) {}

    public function sharedWith(AssigneeIdentity $member): array
    {
        if (! $this->hasActorType($member)) {
            return [];
        }

        return [
            Inbox::ASSIGNEE_TYPE => InboxMember::query()
                ->active()
                ->ownedBy(ActorReference::fromStored($member->type, $member->id))
                ->inboxIds(),
        ];
    }

    private function hasActorType(AssigneeIdentity $member): bool
    {
        return in_array($member->type, $this->actorTypes->types(), true);
    }
}
