<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * A comment was marked as dealt with.
 */
final readonly class CommentResolved extends CommentUpdated {}
