<?php

declare(strict_types=1);

namespace App\Messages\Policies;

use App\Access\Contracts\Policy;
use App\Agents\Enums\AccessType;
use App\Messages\Models\Message;

/**
 * Who may act on a message: anyone granted may send one or ask for an answer, and only the actor the current round
 * is addressed to answers or dismisses it.
 */
final readonly class MessagePolicy implements Policy
{
    public const array MEMBER_ACCESSES = [
        AccessType::Read,
        AccessType::Create,
        AccessType::Edit,
    ];

    public static function model(): string
    {
        return Message::class;
    }
}
