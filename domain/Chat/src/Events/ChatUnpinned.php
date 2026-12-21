<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A chat's tab returned to the unpinned tabs.
 */
final readonly class ChatUnpinned extends ChatPreferenceUpdated {}
