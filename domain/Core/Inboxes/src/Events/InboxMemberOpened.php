<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when the inbox member opened.
 */
final readonly class InboxMemberOpened extends InboxMemberUpdated {}
