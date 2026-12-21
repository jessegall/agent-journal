<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A chat's tab joined the pinned tabs.
 */
final readonly class ChatPinned extends ChatPreferenceUpdated {}
