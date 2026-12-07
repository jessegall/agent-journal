<?php

declare(strict_types=1);

namespace App\Inboxes\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;

/**
 * Who may open an inbox, change who is in one and leave one: every inbox member may open one and leave one it is in,
 * and only an actor granted Edit changes its members.
 */
final readonly class InboxPolicy implements Policy
{
    public const array MEMBER_ACCESSES = [
        AccessType::Create,
        AccessType::Delete,
    ];

    public const array ACCESSES = [
        AccessType::Create,
        AccessType::Edit,
        AccessType::Delete,
    ];

    public static function model(): string
    {
        return Inbox::class;
    }
}
