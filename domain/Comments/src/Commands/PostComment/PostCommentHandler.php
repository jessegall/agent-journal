<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostComment;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Commands\SubmitComment\SubmitCommentCommand;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Dtos\Support\CommentPosition;
use Generator;

/**
 * Posts a comment about a whole record.
 */
#[Atomic]
final readonly class PostCommentHandler extends CommentCommandHandler
{
    /**
     * @return Generator<int, SubmitCommentCommand, mixed, RecordIdentity>
     */
    public function handle(PostCommentCommand $command): Generator
    {
        return yield from Child::result(new SubmitCommentCommand(
            $command->target,
            body: $command->body,
            position: CommentPosition::wholeRecord(),
            submissionKey: $command->submissionKey,
        ));
    }
}
