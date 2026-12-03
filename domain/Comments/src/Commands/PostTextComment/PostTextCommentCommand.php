<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostTextComment;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Support\Data\RecordIdentity;
use App\Support\Text\Dtos\TextRange;
use Domain\Comments\Policies\CommentPolicy;

/**
 * Leaves a comment about an exact place in one version of a record's text. The submission key makes a retry return
 * the first comment instead of a second one.
 *
 * @extends Command<string> the comment's id
 */
#[Authorize(CommentPolicy::class, AccessType::Create)]
final readonly class PostTextCommentCommand extends Command
{
    public function __construct(
        public RecordIdentity $target,
        public string $body,
        public TextRange $range,
        public string $submissionKey,
    ) {}
}
