<?php

declare(strict_types=1);

namespace Domain\Code\Events;

/**
 * A comment on lines of a file was written.
 */
final readonly class CodeCommentCreated implements CodeCommentEvent
{
    public function __construct(
        public string $projectId,
        public string $commentId,
    ) {}
}
