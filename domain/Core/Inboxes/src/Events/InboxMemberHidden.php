<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when a member hid the inbox from its open inboxes.
 */
final readonly class InboxMemberHidden extends InboxMemberUpdated {}
