<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\WriteComment;

use App\Support\Data\RecordIdentity;
use Domain\Comments\CommentCommand;
use Domain\Comments\Dtos\CommentPlace;

/**
 * Writes a comment about a whole record or about a place in its text; only posting a comment runs it.
 *
 * @extends CommentCommand<string> the comment's id
 */
final readonly class WriteCommentCommand extends CommentCommand
{
    public function __construct(
        public RecordIdentity $target,
        public string $body,
        public CommentPlace $place,
        public string $submissionKey,
    ) {}
}
