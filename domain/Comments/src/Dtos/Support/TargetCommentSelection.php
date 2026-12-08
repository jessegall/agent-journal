<?php

declare(strict_types=1);

namespace Domain\Comments\Dtos\Support;

/**
 * The comment a caller asks for by its id, on the record of this type and id.
 */
final readonly class TargetCommentSelection
{
    public function __construct(
        public string $type,
        public string $id,
        public string $commentId,
    ) {}
}
