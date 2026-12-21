<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when the inbox member took the inbox off its favorites.
 */
final readonly class InboxMemberFavoriteRemoved extends InboxMemberUpdated {}
