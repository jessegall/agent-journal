<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos\Support;

use App\Inboxes\Dtos\InboxMemberGroup;

/**
 * The chat a caller asks for by its members.
 *
 * @deprecated
 */
final readonly class MemberChatSelection
{
    public function __construct(public InboxMemberGroup $members) {}
}
