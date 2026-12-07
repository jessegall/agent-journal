<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Access\Contracts\Policy;
use App\Inboxes\Models\Inbox;

/**
 * A policy decides who may act, so its checks are no finding.
 */
final readonly class MemberPolicy implements Policy
{
    public static function model(): string
    {
        return Inbox::class;
    }
}
