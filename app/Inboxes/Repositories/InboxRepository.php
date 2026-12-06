<?php

declare(strict_types=1);

namespace App\Inboxes\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Contracts\InboxRepository as InboxRepositoryContract;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Enums\InboxPermission;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Core's inbox lookup: what the current actor reaches is checked against its attachment after the address resolves.
 */
final readonly class InboxRepository implements InboxRepositoryContract
{
    public function __construct(
        private CurrentActor $actors,
        private InboxEligibility $eligibility,
        #[Resolver]
        private InboxResolver $inboxResolver,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
    ) {}

    public function addressedTo(InboxMemberGroup $members): Inbox|null
    {
        $found = $this->inboxResolver->addressedTo($members)->optional()->resolve();

        if ($found->isEmpty()) {
            return null;
        }

        $inbox = $found->get();

        if (! $this->inboxMemberResolver->isAttached($inbox->id, $this->actors->actor())->resolve()) {
            return null;
        }

        return $inbox;
    }

    public function oldestWithExactly(InboxMemberGroup $members): Inbox|null
    {
        return $this->inboxResolver->oldestLockedWithExactly($members)->locked()->optional()->resolve()->getOrElse(null);
    }

    public function membersOf(string $inboxId): array
    {
        $this->assertAttached($inboxId);

        return $this->inboxMemberResolver->activeActorsFor($inboxId)->resolve();
    }

    public function assertCanEdit(string $inboxId): void
    {
        $this->assertAttached($inboxId);

        if (! $this->eligibility->holds($this->actors->actor(), InboxPermission::EditMembers)) {
            throw InboxUnavailable::forId($inboxId);
        }
    }

    /**
     * @throws InboxUnavailable
     */
    private function assertAttached(string $inboxId): void
    {
        if (! $this->inboxMemberResolver->isAttached($inboxId, $this->actors->actor())->resolve()) {
            throw InboxUnavailable::forId($inboxId);
        }
    }
}
