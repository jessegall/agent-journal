<?php

declare(strict_types=1);

namespace Domain\Code\Events;

/**
 * A resolved comment on lines was put back.
 */
final readonly class CodeCommentReopened implements CodeCommentEvent
{
    public function __construct(
        public string $projectId,
        public string $commentId,
    ) {}
}
