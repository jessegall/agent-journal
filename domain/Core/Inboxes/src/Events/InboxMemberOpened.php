<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when a member opened an inbox.
 */
final readonly class InboxMemberOpened extends InboxMemberUpdated {}
