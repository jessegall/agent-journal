<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when the inbox member took its tab of the inbox off its pinned tabs.
 */
final readonly class InboxMemberUnpinned extends InboxMemberUpdated {}
