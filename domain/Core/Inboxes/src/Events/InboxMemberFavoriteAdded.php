<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * Raised when the inbox member made the inbox one of its favorites.
 */
final readonly class InboxMemberFavoriteAdded extends InboxMemberUpdated {}
