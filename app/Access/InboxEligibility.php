<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Inboxes\Contracts\InboxEligibility as InboxEligibilityContract;
use App\Messages\Enums\InboxPermission;

/**
 * Inbox eligibility of users: every enabled account the owner keeps takes part in inboxes with every permission, and
 * a disabled account or an actor that is not a user none.
 */
final readonly class InboxEligibility implements InboxEligibilityContract
{
    public function isAdmitted(ActorReference $user): bool
    {
        return $user->isUser() && User::isEnabledUser($user->id);
    }

    public function holds(ActorReference $user, InboxPermission $permission): bool
    {
        return $this->isAdmitted($user);
    }

    public function invitableUserIds(int $limit): array
    {
        return User::resolveEnabledIds($limit);
    }
}
