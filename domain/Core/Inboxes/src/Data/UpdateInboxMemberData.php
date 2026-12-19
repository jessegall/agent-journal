<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;

/**
 * A change to the actor's membership of an inbox: whether the actor hides the inbox from its open inboxes.
 */
final class UpdateInboxMemberData extends JournalData
{
    public function __construct(
        public readonly bool $isHidden,
    ) {}
}
