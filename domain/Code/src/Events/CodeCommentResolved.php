<?php

declare(strict_types=1);

namespace Domain\Code\Events;

/**
 * A comment on lines was resolved.
 */
final readonly class CodeCommentResolved implements CodeCommentEvent
{
    public function __construct(
        public string $projectId,
        public string $commentId,
    ) {}
}
