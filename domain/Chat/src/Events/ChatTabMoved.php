<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A member moved their chat tab.
 */
final readonly class ChatTabMoved extends ChatPreferenceUpdated {}
