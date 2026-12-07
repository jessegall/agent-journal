<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostTextComment;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Data\RecordIdentity;
use Domain\Comments\CommentCommand;
use Domain\Comments\Policies\CommentPolicy;
use Domain\Comments\Support\Text\Dtos\TextRange;

/**
 * Leaves a comment about an exact place in one version of a record's text. The submission key makes a retry return
 * the first comment instead of a second one.
 *
 * @extends CommentCommand<RecordIdentity> the comment's identity
 */
#[Authorize(CommentPolicy::class, AccessType::Create)]
final readonly class PostTextCommentCommand extends CommentCommand
{
    public function __construct(
        public RecordIdentity $target,
        public TextRange $range,
        public string $body,
        public string $submissionKey,
    ) {}
}
