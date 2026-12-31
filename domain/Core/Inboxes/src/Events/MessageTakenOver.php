<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * A message that stood already was sent again, and took over what the new sending asks of it.
 */
final readonly class MessageTakenOver extends MessageUpdated {}
