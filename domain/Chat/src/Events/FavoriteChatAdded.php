<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A member added a chat to their favorites.
 */
final readonly class FavoriteChatAdded extends ChatPreferenceUpdated {}
