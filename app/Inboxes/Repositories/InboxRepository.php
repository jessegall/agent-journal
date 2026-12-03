<?php

declare(strict_types=1);

namespace App\Inboxes\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Contracts\InboxRepository as InboxRepositoryContract;
use App\Inboxes\Data\InboxMembers;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Messages\Enums\InboxPermission;
use App\Messages\Exceptions\InboxUnavailable;

/**
 * Core's inbox lookup: what the current actor reaches is checked against its attachment after the address resolves.
 */
final readonly class InboxRepository implements InboxRepositoryContract
{
    public function __construct(private CurrentActor $actors, private InboxEligibility $eligibility) {}

    public function addressedTo(InboxMembers $members): Inbox|null
    {
        $inbox = Inbox::findAddressedTo($members);

        if ($inbox === null || ! InboxMember::isAttached($inbox->id, $this->actors->actor())) {
            return null;
        }

        return $inbox;
    }

    public function oldestWithExactly(InboxMembers $members): Inbox|null
    {
        return Inbox::findOldestLockedWithExactly($members);
    }

    public function membersOf(string $inboxId): array
    {
        $this->assertAttached($inboxId);

        return InboxMember::resolveActiveActorsOf($inboxId);
    }

    public function assertCanManage(string $inboxId): void
    {
        $this->assertAttached($inboxId);

        if (! $this->eligibility->holds($this->actors->actor(), InboxPermission::ManageMembers)) {
            throw InboxUnavailable::forId($inboxId);
        }
    }

    /**
     * @throws InboxUnavailable
     */
    private function assertAttached(string $inboxId): void
    {
        if (! InboxMember::isAttached($inboxId, $this->actors->actor())) {
            throw InboxUnavailable::forId($inboxId);
        }
    }
}
