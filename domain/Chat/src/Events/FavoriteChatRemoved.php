<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A member removed a chat from their favorites.
 */
final readonly class FavoriteChatRemoved extends ChatPreferenceUpdated {}
