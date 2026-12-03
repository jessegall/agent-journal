<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\Contracts\ActorTypes;
use App\Assignments\Contracts\SharedHolders as SharedHoldersContract;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Support\ActorReference;
use App\Support\Assign\AssigneeIdentity;

/**
 * An actor shares the work of every inbox it is attached to.
 */
final readonly class SharedHolders implements SharedHoldersContract
{
    public function __construct(private ActorTypes $actorTypes) {}

    public function sharedWith(AssigneeIdentity $member): array
    {
        if (! in_array($member->type, $this->actorTypes->types(), true)) {
            return [];
        }

        return [
            Inbox::ASSIGNEE_TYPE => InboxMember::query()
                ->active()
                ->ofActor(ActorReference::fromStored($member->type, $member->id))
                ->inboxIds(),
        ];
    }
}
