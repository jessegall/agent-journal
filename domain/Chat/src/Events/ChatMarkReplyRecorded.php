<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * Raised when the reply of a chat mark was recorded.
 */
final readonly class ChatMarkReplyRecorded extends ChatMarkUpdated {}
