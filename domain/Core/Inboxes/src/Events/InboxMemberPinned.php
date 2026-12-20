<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when the inbox member pinned its tab of the inbox.
 */
final readonly class InboxMemberPinned extends InboxMemberUpdated {}
