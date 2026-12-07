<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Access\Contracts\Policy;
use App\Inboxes\Models\InboxMember;

/**
 * A policy on an inbox's member, a child model, which its root's policy covers: found.
 */
final readonly class InboxMemberPolicy implements Policy
{
    public static function model(): string
    {
        return InboxMember::class;
    }
}
