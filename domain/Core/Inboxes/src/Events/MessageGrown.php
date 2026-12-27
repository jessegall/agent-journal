<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * The rest of a text that was still being written when its start was kept stands in its message now.
 */
final readonly class MessageGrown extends MessageUpdated {}
