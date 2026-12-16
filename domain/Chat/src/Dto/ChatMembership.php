<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;

/**
 * Whether the actor who changes a chat's cards is a member of the chat.
 */
final class ChatMembership extends JournalDto
{
    public function __construct(
        public readonly bool $isMember,
    ) {}
}
