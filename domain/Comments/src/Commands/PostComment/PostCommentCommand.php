<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostComment;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Comments\CommentCommand;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Policies\CommentPolicy;

/**
 * Leaves a comment about a whole record the actor may read, or about an exact place in one version of its text. The
 * submission key makes a retry return the first comment instead of a second one.
 *
 * @extends CommentCommand<RecordIdentity> the comment's identity
 */
#[HandledBy(PostCommentHandler::class)]
#[Authorize(CommentPolicy::class, AccessType::Create)]
final readonly class PostCommentCommand extends CommentCommand
{
    public function __construct(
        public RecordIdentity $target,
        public CommentPosition $position,
        public string $body,
        public string $submissionKey,
    ) {}
}
