<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostComment;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Scripts\Contracts\ScriptAvailable;
use App\Support\Data\RecordIdentity;
use Domain\Comments\CommentCommand;
use Domain\Comments\Policies\CommentPolicy;

/**
 * Leaves a comment about a whole record the actor may read. The submission key makes a retry return the first comment
 * instead of a second one.
 *
 * @extends CommentCommand<RecordIdentity> the comment's id
 */
#[Authorize(CommentPolicy::class, AccessType::Create)]
final readonly class PostCommentCommand extends CommentCommand implements ScriptAvailable
{
    public function __construct(
        public RecordIdentity $target,
        public string $body,
        public string $submissionKey,
    ) {}
}
