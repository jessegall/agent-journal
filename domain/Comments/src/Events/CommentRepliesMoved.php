<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * Raised when the replies of a comment went to another one.
 */
final readonly class CommentRepliesMoved extends CommentUpdated {}
