<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Inboxes\Contracts\InboxEligibility as InboxEligibilityContract;
use App\Messages\Enums\InboxPermission;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Inbox eligibility of users: every enabled account takes part in inboxes, the owner with every permission and any
 * other account with the permissions members hold; a disabled account or an actor that is not a user none.
 */
final readonly class InboxEligibility implements InboxEligibilityContract
{
    public function __construct(private AccessConfiguration $settings, #[Resolver]
        private UserResolver $userResolver) {}

    public function isAdmitted(ActorReference $user): bool
    {
        return ActorAbility::UsesInboxInBrowser->isHeldBy($user) && $this->userResolver->isEnabledUser($user->id)->resolve();
    }

    public function holds(ActorReference $user, InboxPermission $permission): bool
    {
        if (! $this->isAdmitted($user)) {
            return false;
        }

        return $this->isOwner($user) || $permission->isHeldByMembers();
    }

    public function userIdsThatCanBeInvited(int $limit): array
    {
        return $this->userResolver->enabledIds($limit)->resolve();
    }

    private function isOwner(ActorReference $user): bool
    {
        return $this->settings->ownerId !== null && $user->id === $this->settings->ownerId;
    }
}
