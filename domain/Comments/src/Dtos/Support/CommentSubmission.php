<?php

declare(strict_types=1);

namespace Domain\Comments\Dtos\Support;

use App\Support\Data\RecordIdentity;

/**
 * What one submission of a comment says: the record, the place in it and the exact body. Its digest sets a retry
 * of the same comment apart from a second comment sent under the same submission key.
 */
final readonly class CommentSubmission
{
    public function __construct(
        public RecordIdentity $target,
        public CommentPosition $position,
        public string $body,
    ) {}

    public function digest(): string
    {
        $fields = [
            'comment',
            $this->position->digestFields(),
            $this->target->type,
            $this->target->id,
            $this->body,
        ];

        return hash('sha256', (string) json_encode($fields));
    }
}
