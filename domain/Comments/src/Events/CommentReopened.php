<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * A comment that was dealt with stands beside the text again.
 */
final readonly class CommentReopened extends CommentUpdated {}
