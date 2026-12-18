<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * Raised when the comment replies moved.
 */
final readonly class CommentRepliesMoved extends CommentUpdated {}
