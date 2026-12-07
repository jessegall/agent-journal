<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\SubmitComment;

use App\Support\Data\RecordIdentity;
use Domain\Comments\CommentCommand;
use Domain\Comments\Dtos\Support\CommentPlace;

/**
 * Submits a comment about a whole record or about a place in its text; only posting a comment runs it.
 *
 * @extends CommentCommand<string> the comment's id
 */
final readonly class SubmitCommentCommand extends CommentCommand
{
    public function __construct(
        public RecordIdentity $target,
        public CommentPlace $place,
        public string $body,
        public string $submissionKey,
    ) {}
}
