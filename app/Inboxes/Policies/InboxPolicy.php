<?php

declare(strict_types=1);

namespace App\Inboxes\Policies;

use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;

/**
 * Who may open an inbox, change who is in one and leave one: every inbox member may open one and leave one it is in,
 * and only an actor granted Edit changes its members. Changing or leaving an inbox needs the caller in it, or the
 * journal.
 */
final readonly class InboxPolicy implements Policy
{
    public const array MESSAGE_ACCESSES = [
        AccessType::View,
        AccessType::Create,
        AccessType::Update,
    ];

    public const array MEMBER_ACCESSES = [
        AccessType::Create,
        AccessType::Delete,
        ...self::MESSAGE_ACCESSES,
    ];

    public const array ACCESSES = [
        AccessType::View,
        AccessType::Create,
        AccessType::Update,
        AccessType::Delete,
        AccessType::Admin,
    ];

    public static function model(): string
    {
        return Inbox::class;
    }
}
