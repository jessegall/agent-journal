<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Actors\Contracts\Actor;

/**
 * Answers whether an actor may use inboxes outside a policy: found as a permission answered.
 */
final readonly class InboxAdmission
{
    public function admitsToInboxes(Actor $actor): bool
    {
        return $actor->actorId() !== '';
    }

    public function label(): string
    {
        return 'inboxes';
    }
}
